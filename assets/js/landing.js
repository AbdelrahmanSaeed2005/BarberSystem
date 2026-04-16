(function () {
  'use strict';
  if (localStorage.getItem('bf_landing_theme') === 'dark') {
    document.documentElement.classList.add('dark');
  }
  document.getElementById('themeLanding')?.addEventListener('click', function () {
    document.documentElement.classList.toggle('dark');
    localStorage.setItem(
      'bf_landing_theme',
      document.documentElement.classList.contains('dark') ? 'dark' : 'light'
    );
  });
})();
