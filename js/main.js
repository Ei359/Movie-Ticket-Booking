// Movie Booking System Main JavaScript

console.log("Movie Booking System Loaded");

// Navbar hover and active effect

document.addEventListener("DOMContentLoaded", function () {
  const menuLinks = document.querySelectorAll("#mainMenu .nav-link");

  const activeMenu = localStorage.getItem("activeMenu");

  if (activeMenu) {
    menuLinks.forEach(function (link) {
      if (link.href === activeMenu) {
        link.classList.add("active", "bg-primary", "text-white", "shadow-sm");
      }
    });
  }

  menuLinks.forEach(function (link) {
    link.addEventListener("mouseenter", function () {
      if (!this.classList.contains("active")) {
        this.classList.add("bg-primary", "text-white", "shadow-sm");
      }
    });

    link.addEventListener("mouseleave", function () {
      if (!this.classList.contains("active")) {
        this.classList.remove("bg-primary", "text-white", "shadow-sm");
      }
    });

    link.addEventListener("click", function () {
      menuLinks.forEach(function (item) {
        item.classList.remove(
          "active",
          "bg-primary",
          "text-white",
          "shadow-sm",
        );
      });

      this.classList.add("active", "bg-primary", "text-white", "shadow-sm");

      localStorage.setItem("activeMenu", this.href);
    });
  });
});

// Login Register Button Effect

document.addEventListener("DOMContentLoaded", function () {
  const authButtons = document.querySelectorAll("#loginBtn,#registerBtn");

  authButtons.forEach(function (button) {
    button.addEventListener("mouseenter", function () {
      if (this.id === "loginBtn") {
        this.classList.remove("btn-outline-primary");

        this.classList.add("btn-primary", "shadow-sm");
      }

      if (this.id === "registerBtn") {
        this.classList.remove("btn-primary");

        this.classList.add("btn-success", "shadow-sm");
      }
    });

    button.addEventListener("mouseleave", function () {
      if (!this.classList.contains("active-btn")) {
        if (this.id === "loginBtn") {
          this.classList.remove("btn-primary", "shadow-sm");

          this.classList.add("btn-outline-primary");
        }

        if (this.id === "registerBtn") {
          this.classList.remove("btn-success", "shadow-sm");

          this.classList.add("btn-primary");
        }
      }
    });
  });
});
