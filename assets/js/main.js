// Mark the current page when a matching navigation link exists.
document.querySelectorAll("nav a").forEach((link) => {
  if (link.href === window.location.href) {
    link.setAttribute("aria-current", "page");
  }
});
