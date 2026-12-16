<?php
namespace App\Services;

use App\Models\Job;
use App\Models\OpportunityCandidate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class OpportunityCollector
{
    public function collect(string $key, array $source, int $owner, bool $dryRun = false): array
    {
        $rows = $this->fetch($source + ['key' => $key]);
        $accepted = 0;
        foreach ($rows as $row) {
            if (empty($row['reference']) || empty($row['title']) || !$this->webUrl($row['source_url'] ?? '')) continue;
            // Retain original dates. Refreshing a feed must not make old work look new.
            $published = $this->date($row['posted_at'] ?? null);
            if ($published && $published->gt(now()->addMinutes(5))) continue;
            $row['topic'] = $this->topic($row['title'].' '.strip_tags($row['description'] ?? '').' '.implode(' ',(array)($row['industry'] ?? [])));
            $row['opportunity_kind'] = $row['opportunity_kind'] ?? 'job';
            $row['description'] = \App\Support\PlainText::from($row['description'] ?? '');
            if ($dryRun) { $accepted++; continue; }
            $candidate = OpportunityCandidate::firstOrNew(['source_key'=>$key,'reference'=>(string)$row['reference']]);
            $wasNew = !$candidate->exists;
            $oldPayload = $candidate->payload;
            $changed = $candidate->exists && $oldPayload !== $row;
            $status = $candidate->status ?: 'pending';
            // Never retain a human approval after content/requirements change.
            if ($changed && in_array($status,['approved','published'],true)) $status = 'pending';
            $candidate->fill([
                'fingerprint'=>hash('sha256',Str::lower(trim($row['title'])).'|'.Str::lower(trim($row['provider_name'] ?? '')).'|'.($published?->toDateString() ?? '')),
                'kind'=>$row['opportunity_kind'],'title'=>Str::limit($row['title'],250,''),
                'summary'=>Str::limit($row['description'],360), 'source_url'=>$row['source_url'],
                'payload'=>$row,'published_at'=>$published,'deadline'=>$this->date($row['expires_at'] ?? null),
                'checked_at'=>now(),'status'=>$status,
            ])->save();
            if ($source['adapter'] === 'editorial' && $wasNew) {
                $review=collect($source['entries'])->firstWhere('reference',$row['reference']);
                $candidate->update(['status'=>'approved','eligible_countries'=>$review['eligible_countries'],
                    'worldwide'=>false,'evidence_url'=>$row['source_url'],'review_note'=>$review['review_note']]);
            }
            $accepted++;
            if (!($source['publish'] ?? false) || $status === 'rejected' || $row['opportunity_kind'] === 'funding' || ($row['availability'] ?? '') === 'talent-network') continue;
            // Only declared, attributed syndication feeds auto-publish. Unknown eligibility stays queued.
            $probe = new Job([
                'description'=>$row['description'],'listing_origin'=>'external','source_url'=>$row['source_url'],
                'source_checked_at'=>now(),'published_at'=>$published,'delivery_mode'=>$row['delivery_mode'] ?? 'remote',
                'country_code'=>$row['country_code'] ?? null,'source_metadata'=>$row,
                'source_expires_at'=>$this->date($row['expires_at'] ?? null),
            ]);
            $country = $row['country_code'] ?? ($row['allowed_countries'][0] ?? null);
            if (!app(DiscoveryFeed::class)->eligible($probe,$country)) {
                Job::where('source_name',$source['name'])->where('source_reference',$row['reference'])->update(['source_checked_at'=>null]);
                continue;
            }
            $result = app(MarketplaceFeedImporter::class)->import('jobs',[$row],$owner,$source['name']);
            if ($result['skipped']) throw new RuntimeException('Listing import rejected: '.$result['errors'][0]['message']);
            if (!empty($result['ignored'])) continue; // no business contact: kept as a lead, not published
            $candidate->update(['status'=>'published']);
        }
        if (!$dryRun) {
            // Absence from a limited feed is not proof of closure. Expire only explicit deadlines.
            OpportunityCandidate::where('source_key',$key)->whereNotNull('deadline')->where('deadline','<=',now())->update(['status'=>'expired']);
        }
        return ['fetched'=>count($rows),'accepted'=>$accepted];
    }

    private function fetch(array $source): array
    {
        if ($source['adapter'] === 'himalayas') return app(HimalayasFeed::class)->fetch($source);
        if ($source['adapter'] === 'editorial') {
            $items=[];
            foreach ($source['entries'] as $entry) {
                if (Carbon::parse($entry['expires_at'])->isPast()) continue;
                $this->checkRobots($entry['source_url']);
                $body=$this->request($entry['source_url'])->body();
                $text=preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($body),ENT_QUOTES|ENT_HTML5,'UTF-8'));
                foreach ($entry['required_text'] as $phrase) {
                    if (mb_stripos($text,$phrase)===false) throw new RuntimeException('Reviewed programme requirements changed; review before republication.');
                }
                $row=$entry;
                unset($row['required_text'],$row['review_note'],$row['eligible_countries']);
                $row['content_digest']=hash('sha256',$text);
                $row['provider_name']=$source['name'];$row['opportunity_kind']='funding';
                $items[]=$row;
            }
            return $items;
        }
        if ($source['adapter'] === 'lever') {
            // Public employer API. Never treat a talent pool as an active paid brief.
            $items=[];
            for ($page=0;$page<10;$page++) {
                $batch=$this->request($source['url'],array_merge($source['query'] ?? [],['mode'=>'json','limit'=>100,'skip'=>$page*100]))->json();
                if (!is_array($batch) || !array_is_list($batch)) throw new RuntimeException('Unexpected employer postings response.');
                foreach ($batch as $j) {
                    $description=trim(implode("\n",array_filter(array_merge(
                        [$j['descriptionPlain'] ?? strip_tags($j['description'] ?? '')],
                        array_map(fn($list)=>($list['text'] ?? '').' '.strip_tags($list['content'] ?? ''),$j['lists'] ?? []),
                        [$j['additionalPlain'] ?? strip_tags($j['additional'] ?? '')]
                    ))));
                    $categories=$j['categories'] ?? [];
                    $pool=preg_match('/not an active job|not a(n? )?(?:current|active) (?:job|opening)|talent (?:pool|community)|trainers network|general application/i',($j['text'] ?? '').' '.$description.' '.($categories['team'] ?? ''))===1;
                    $freelance=preg_match('/freelance|independent contract|project.based/i',($categories['commitment'] ?? '').' '.$description)===1;
                    $locations=$categories['allLocations'] ?? [$categories['location'] ?? ''];
                    $countries=[];$global=false;
                    foreach ($locations as $location) {
                        if (in_array(strtolower(trim($location)),['worldwide','global','remote, worldwide'],true)) $global=true;
                        foreach (config('marketplace.discovery_countries',[]) as $code=>$name) {
                            if (strcasecmp(trim($location),$name)===0) $countries[]=$code;
                        }
                    }
                    // Mixed global/regional location metadata is not global permission.
                    $geography=$countries ? ['delivery_mode'=>'remote','allowed_countries'=>array_values(array_unique($countries))] : ['delivery_mode'=>$global?'global':'remote'];
                    $timestamp=$j['createdAt'] ?? null;
                    $items[]=array_merge($geography,[
                        'reference'=>(string)($j['id'] ?? ''),'title'=>$j['text'] ?? '',
                        'description'=>$description,'source_url'=>$j['hostedUrl'] ?? '',
                        'contact_url'=>$j['applyUrl'] ?? $j['hostedUrl'] ?? '',
                        'provider_name'=>$source['employer'],'location'=>implode(' / ',$locations),
                        'posted_at'=>is_numeric($timestamp)?Carbon::createFromTimestampUTC((int)floor($timestamp/1000))->toIso8601String():null,
                        'job_type'=>$freelance?'contract':'full-time','opportunity_kind'=>$freelance?'gig':'job',
                        'availability'=>$pool?'talent-network':'active-opening','contact_policy'=>'provider_application',
                        'industry'=>[$categories['department'] ?? '',$categories['team'] ?? ''],
                    ]);
                }
                if (count($batch)<100) return $items;
            }
            throw new RuntimeException('Employer pagination limit reached; incomplete snapshot withheld.');
        }
        if ($source['adapter'] === 'hn') {
            $hits=$this->request($source['url'],['query'=>'SEEKING FREELANCER','tags'=>'comment','hitsPerPage'=>50,
                'numericFilters'=>'created_at_i>'.now()->subDays(7)->timestamp])->json('hits');
            if (!is_array($hits)) throw new RuntimeException('Unexpected community search response.');
            $items=[];
            foreach ($hits as $hit) {
                $text=strip_tags($hit['comment_text'] ?? '');
                if (!preg_match('/^\s*SEEKING FREELANCER\b/i',$text) || !ctype_digit((string)($hit['objectID'] ?? ''))) continue;
                $items[]=['reference'=>(string)$hit['objectID'],'title'=>Str::limit($text,120,''),
                    'description'=>Str::limit($text,1000),'source_url'=>'https://news.ycombinator.com/item?id='.$hit['objectID'],
                    'provider_name'=>$hit['author'] ?? '', 'posted_at'=>$hit['created_at'] ?? null,
                    'opportunity_kind'=>'gig','delivery_mode'=>'remote'];
            }
            return $items;
        }
        if ($source['adapter'] === 'github') {
            $issues=$this->request($source['url'],['q'=>'is:issue is:open label:bounty created:>='.now()->subDays(7)->toDateString(),'sort'=>'created','order'=>'desc','per_page'=>50])->json('items');
            if (!is_array($issues)) throw new RuntimeException('Unexpected bounty search response.');
            $items=[];
            foreach ($issues as $issue) {
                if (isset($issue['pull_request']) || ($issue['state'] ?? '')!=='open') continue;
                $items[]=['reference'=>(string)$issue['id'],'title'=>$issue['title'] ?? '',
                    'description'=>Str::limit(strip_tags($issue['body'] ?? ''),1000),'source_url'=>$issue['html_url'] ?? '',
                    'provider_name'=>str_replace('https://api.github.com/repos/','',$issue['repository_url'] ?? ''),
                    'posted_at'=>$issue['created_at'] ?? null,'opportunity_kind'=>'paid-task','delivery_mode'=>'remote'];
            }
            return $items;
        }
        if ($source['adapter'] === 'bluesky') {
            $posts=$this->request($source['url'],['q'=>'hiring freelance','sort'=>'latest','limit'=>100,'since'=>now()->subDays(7)->toIso8601String()])->json('posts');
            if (!is_array($posts)) throw new RuntimeException('Unexpected public social-search response.');
            $items=[];
            foreach ($posts as $post) {
                $text=(string)($post['record']['text'] ?? '');
                // A person advertising their services is not a client hiring brief.
                if (!preg_match('/(?:hiring|looking for|seeking|need a)/i',$text) || preg_match('/(?:for hire|hire me|available for work)/i',$text)) continue;
                $uri=(string)($post['uri'] ?? '');$parts=explode('/',$uri);
                if (!str_starts_with($uri,'at://') || count($parts)!==5 || !preg_match('/^[a-zA-Z0-9:._%-]+$/',$parts[2]) || !preg_match('/^[a-zA-Z0-9]+$/',$parts[4])) continue;
                $items[]=['reference'=>$uri,'title'=>Str::limit($text,120,''),'description'=>Str::limit($text,500),
                    'source_url'=>'https://bsky.app/profile/'.$parts[2].'/post/'.$parts[4],
                    'posted_at'=>$post['record']['createdAt'] ?? null,'provider_name'=>$post['author']['handle'] ?? '',
                    'opportunity_kind'=>'gig','delivery_mode'=>'remote'];
            }
            return $items;
        }
        if (in_array($source['adapter'],['grantsgov','eufunding'],true) || ($source['adapter']==='rss' && ($source['kind'] ?? null)==='funding')) {
            return app(FundingFeeds::class)->fetch($source, fn (string $url) => $this->checkRobots($url));
        }
        if (in_array($source['adapter'],['rss','wwr'],true)) {
            $this->checkRobots($source['url']);
            $body = $this->request($source['url'])->body();
            if (strlen($body)>6_000_000 || stripos($body,'<!DOCTYPE') !== false || stripos($body,'<!ENTITY') !== false) throw new RuntimeException('Unsafe or oversized XML feed.');
            $xml = simplexml_load_string($body,'SimpleXMLElement',LIBXML_NONET | LIBXML_NOCDATA);
            if (!$xml) throw new RuntimeException('Invalid RSS feed.');
            $items=[];
            foreach ($xml->channel->item ?? [] as $entry) {
                if ($source['adapter']==='wwr') {
                    $title=(string)$entry->title;$parts=explode(': ',$title,2);
                    $description=trim(html_entity_decode(strip_tags((string)$entry->description),ENT_QUOTES|ENT_HTML5,'UTF-8'));
                    $location=trim((string)$entry->region);
                    $geo=$this->geography($location==='Anywhere in the World'?'Worldwide':$location);
                    $kind=strcasecmp((string)$entry->type,'Contract')===0 && preg_match('/freelance|independent contract|project.based/i',$title.' '.$description) ? 'gig':'job';
                    $pool=preg_match('/application to join the network|not an active job|talent (?:pool|community)|roles as they arise/i',$description)===1;
                    $items[]=array_merge($geo,[
                        'reference'=>(string)($entry->guid ?: $entry->link),'title'=>$parts[1] ?? $title,
                        'provider_name'=>count($parts)>1?$parts[0]:'','source_url'=>(string)$entry->link,'contact_url'=>(string)$entry->link,
                        'description'=>$description,'posted_at'=>(string)$entry->pubDate,'expires_at'=>(string)$entry->expires_at,
                        'location'=>$location,'opportunity_kind'=>$kind,'job_type'=>$kind==='gig'?'contract':'full-time',
                        'availability'=>$pool?'talent-network':'active-opening','contact_policy'=>'provider_application',
                        'industry'=>[(string)$entry->category],
                    ]);
                    if(count($items)>=100)break;
                    continue;
                }
                $items[]=['reference'=>(string)($entry->guid ?: $entry->link),'title'=>(string)$entry->title,
                    'source_url'=>(string)$entry->link,'description'=>Str::limit(strip_tags((string)$entry->description),500),
                    'posted_at'=>(string)$entry->pubDate,'opportunity_kind'=>$source['kind'] ?? 'job',
                    'provider_name'=>$source['name'],'delivery_mode'=>'remote'];
                if (count($items)>=100) break;
            }
            return $items;
        }
        $rows=[]; $cursor=null; $seen=[];
        for ($page=0;$page<5;$page++) {
            $params=$source['adapter']==='jobicy' ? array_filter(['count'=>200,'cursor'=>$cursor]) : [];
            $data=$this->request($source['url'],$params)->json();
            $batch=$source['adapter']==='jobicy' ? ($data['jobs'] ?? null) : $data;
            if (!is_array($batch)) throw new RuntimeException('Unexpected feed response.');
            foreach ($batch as $raw) {
                if (!is_array($raw) || empty($raw['id'])) continue; // Remote OK legal notice is not a job.
                $rows[]=$source['adapter']==='jobicy' ? $this->jobicy($raw) : $this->remoteok($raw);
            }
            $cursor=$source['adapter']==='jobicy' ? ($data['nextCursor'] ?? null) : null;
            if (!$cursor || isset($seen[$cursor])) break;
            $seen[$cursor]=true;
        }
        return $rows;
    }

    private function jobicy(array $j): array
    {
        $types=array_map(fn($s)=>strtolower(str_replace(' ','-', $s)),(array)($j['jobType'] ?? []));
        $location=trim($j['jobGeo'] ?? '');
        return array_merge($this->geography($location),[
            'reference'=>(string)$j['id'],'title'=>$j['jobTitle'] ?? '', 'description'=>$j['jobDescription'] ?? '',
            'source_url'=>$j['url'] ?? '', 'contact_url'=>$j['url'] ?? '', 'provider_name'=>$j['companyName'] ?? '',
            'location'=>$location,'job_type'=>in_array('full-time',$types,true)?'full-time':(in_array('part-time',$types,true)?'part-time':'contract'),
            'opportunity_kind'=>in_array('freelance',$types,true)?'gig':'job',
            'contact_policy'=>'provider_application','posted_at'=>$j['pubDate'] ?? null,
            'currency_code'=>$j['salaryCurrency'] ?? 'USD','price_min'=>$j['salaryMin'] ?? 0,'price_max'=>$j['salaryMax'] ?? 0,
            'salary_period'=>$j['salaryPeriod'] ?? null,'industry'=>$j['jobIndustry'] ?? [],
        ]);
    }

    private function remoteok(array $j): array
    {
        $tags=array_map('strtolower',(array)($j['tags'] ?? []));
        $location=trim($j['location'] ?? '');
        return array_merge($this->geography($location),[
            'reference'=>(string)$j['id'],'title'=>$j['position'] ?? '', 'description'=>$j['description'] ?? '',
            'source_url'=>$j['url'] ?? '', 'contact_url'=>$j['url'] ?? '', 'provider_name'=>$j['company'] ?? '',
            'location'=>$location,'job_type'=>in_array('freelance',$tags,true)?'contract':'full-time',
            'opportunity_kind'=>in_array('freelance',$tags,true)?'gig':'job',
            'contact_policy'=>'provider_application','posted_at'=>$j['date'] ?? null,
            'currency_code'=>'USD','price_min'=>$j['salary_min'] ?? 0,'price_max'=>$j['salary_max'] ?? 0,'salary_period'=>'yearly','industry'=>$j['tags'] ?? [],
        ]);
    }

    private function geography(string $location): array
    {
        if (in_array(strtolower($location),['anywhere','worldwide','global'],true)) return ['delivery_mode'=>'global'];
        foreach (config('marketplace.discovery_countries',[]) as $code=>$name) {
            if (strcasecmp($location,$name)===0 || strcasecmp($location,$code)===0) return ['delivery_mode'=>'remote','country_code'=>$code,'allowed_countries'=>[$code]];
        }
        return ['delivery_mode'=>'remote']; // Blank location is not a worldwide permission.
    }

    private function topic(string $text): string
    {
        if (preg_match('/data annotat|data label|ai train|model evaluat|ai tutor|rlhf|search evaluat|ai coding|ai task|ai evaluat/i',$text)) return 'ai-tasks';
        if (preg_match('/customer (?:support|service|success)|chat support|email support/i',$text)) return 'customer-service';
        return 'general';
    }

    private function request(string $url,array $params=[])
    {
        $response=Http::withHeaders(['User-Agent'=>'SwiftKudiOpportunityBot/1.0 (+https://swiftkudi.com)','Accept'=>'application/json, application/rss+xml, application/xml;q=0.9'])
            ->withOptions(['allow_redirects'=>false])->timeout(30)->get($url,$params);
        if (!$response->successful()) throw new RuntimeException('Source returned HTTP '.$response->status().'; retry on the next scheduled pass.');
        if (strlen($response->body())>5_000_000) throw new RuntimeException('Source response exceeds size limit.');
        return $response;
    }

    private function checkRobots(string $url): void
    {
        $root=parse_url($url,PHP_URL_SCHEME).'://'.parse_url($url,PHP_URL_HOST);
        $response=Http::timeout(15)->withOptions(['allow_redirects'=>false])->get($root.'/robots.txt');
        if ($response->status()===404) return;
        if (!$response->successful()) throw new RuntimeException('Cannot verify robots.txt.');
        // Conservative: respect applicable wildcard and named bot groups, including path prefixes.
        $applies=false; $path=parse_url($url,PHP_URL_PATH) ?: '/';
        foreach (preg_split('/\R/',$response->body()) as $line) {
            $line=trim(explode('#',$line,2)[0]);
            if (stripos($line,'User-agent:')===0) $applies=in_array(strtolower(trim(substr($line,11))),['*','swiftkudiopportunitybot'],true);
            if ($applies && stripos($line,'Disallow:')===0) {
                $rule=trim(substr($line,9));
                if ($rule!=='' && preg_match('~^'.str_replace(['\\*','\\$'],['.*','$'],preg_quote($rule,'~')).'~',$path)) throw new RuntimeException('Source disallows this feed path.');
            }
        }
    }
    private function date($value): ?Carbon { try {return blank($value)?null:Carbon::parse($value);} catch (\Throwable $e) {return null;} }
    private function webUrl(string $url):bool {return filter_var($url,FILTER_VALIDATE_URL) && in_array(parse_url($url,PHP_URL_SCHEME),['https','http'],true);}
}
