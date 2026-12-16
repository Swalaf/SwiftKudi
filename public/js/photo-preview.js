// Photo pickers: show the chosen pictures straight away (data-photo-preview="target id").
document.addEventListener('change', function (event) {
  var input = event.target;
  if (!input.matches || !input.matches('input[type=file][data-photo-preview]')) return;
  var target = document.getElementById(input.dataset.photoPreview);
  if (!target) return;
  target.innerHTML = '';
  Array.prototype.slice.call(input.files || [], 0, 4).forEach(function (file) {
    if (!/^image\//.test(file.type)) return;
    var img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    img.alt = '';
    img.className = input.dataset.photoReplace ? 'h-20 w-20 rounded-2xl object-cover' : 'h-20 w-20 rounded-lg object-cover';
    target.appendChild(img);
  });
});
