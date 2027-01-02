const searchForm = document.querySelector('#search-form');

if (searchForm) {
  const searchInput = document.querySelector('#search');
  const message = document.createElement('p');
  message.setAttribute('role', 'alert');
  searchForm.after(message);

  searchForm.addEventListener('submit', (event) => {
    if (searchInput.value.trim() === '') {
      event.preventDefault();
      message.textContent = 'Please type something to search for.';
      searchInput.focus();
    }
  });
  searchInput.addEventListener('input', () => { message.textContent = ''; });
}

document.querySelectorAll('form[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  });
});