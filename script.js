function toggleMenu() {
  const nav = document.getElementById('navLinks');
  if (nav) nav.classList.toggle('show');
}

function confirmDelete() {
  return confirm('Kya aap sach me delete karna chahte ho?');
}
