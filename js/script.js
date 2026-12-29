const searchForm = document.querySelector('#search-form');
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

searchInput.addEventListener('input', () => {
  message.textContent = '';
});