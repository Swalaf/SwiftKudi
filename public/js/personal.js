(() => {
  document.querySelectorAll('[data-personal-preferences]').forEach(form => {
    const goal = () => (form.querySelector('[name="goal"]:checked') || form.querySelector('[name="goal"]'))?.value;
    const update = () => form.querySelectorAll('[data-pe-goals]').forEach(field => {
      field.hidden = !field.dataset.peGoals.split(' ').includes(goal());
    });
    form.querySelectorAll('[name="goal"]').forEach(input => input.addEventListener('change', update));
    update();
  });
})();
