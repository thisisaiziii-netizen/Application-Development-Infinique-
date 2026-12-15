document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
      if (!confirm(element.dataset.confirm || 'Are you sure?')) event.preventDefault();
    });
  });
});


// Switch between the login and registration panels on login.php.
function showForm(formId) {
  document.querySelectorAll('.form-box').forEach((form) => form.classList.remove('active'));
  const selected = document.getElementById(formId);
  if (selected) selected.classList.add('active');
}
