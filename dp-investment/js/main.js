/* =========================================================
   D&P Investment Company — Main script
   ========================================================= */
(function () {
  "use strict";

  document.documentElement.classList.add("js");
  var cfg = window.SITE_CONFIG || {};

  /* ---------- Contact details from config ---------- */
  function waLink(message) {
    return "https://wa.me/" + cfg.whatsappNumber + "?text=" + encodeURIComponent(message);
  }

  document.querySelectorAll(".js-phone").forEach(function (a) {
    a.href = "tel:" + cfg.phone;
    a.textContent = cfg.phoneDisplay || cfg.phone;
  });
  document.querySelectorAll(".js-email").forEach(function (a) {
    a.href = "mailto:" + cfg.email;
    a.textContent = cfg.email;
  });
  document.querySelectorAll(".js-location").forEach(function (el) {
    el.textContent = cfg.location;
  });
  document.querySelectorAll(".js-wa").forEach(function (a) {
    var service = a.getAttribute("data-wa-service");
    var msg = service
      ? cfg.whatsappServiceMessage.replace("{service}", service)
      : cfg.whatsappMessage;
    a.href = waLink(msg);
  });

  var yearEl = document.getElementById("year");
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  /* ---------- Header: background on scroll, back-to-top ---------- */
  var header = document.getElementById("siteHeader");
  var toTop = document.getElementById("toTop");
  function onScroll() {
    var y = window.scrollY;
    header.classList.toggle("scrolled", y > 40);
    toTop.classList.toggle("show", y > 600);
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  /* ---------- Mobile menu ---------- */
  var toggle = document.getElementById("navToggle");
  var nav = document.getElementById("mainNav");

  function setMenu(open) {
    nav.classList.toggle("open", open);
    toggle.setAttribute("aria-expanded", String(open));
    toggle.setAttribute("aria-label", open ? "Close menu" : "Open menu");
    document.body.classList.toggle("nav-open", open);
  }
  toggle.addEventListener("click", function () {
    setMenu(!nav.classList.contains("open"));
  });
  nav.querySelectorAll("a").forEach(function (a) {
    a.addEventListener("click", function () { setMenu(false); });
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && nav.classList.contains("open")) {
      setMenu(false);
      toggle.focus();
    }
  });
  window.addEventListener("resize", function () {
    if (window.innerWidth > 900 && nav.classList.contains("open")) setMenu(false);
  });

  /* ---------- Active nav link ---------- */
  var links = Array.prototype.slice.call(document.querySelectorAll(".nav-link"));
  var sections = links
    .map(function (l) { return document.querySelector(l.getAttribute("href")); })
    .filter(Boolean);

  if ("IntersectionObserver" in window) {
    var navObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          links.forEach(function (l) {
            l.classList.toggle("active", l.getAttribute("href") === "#" + entry.target.id);
          });
        }
      });
    }, { rootMargin: "-45% 0px -50% 0px" });
    sections.forEach(function (s) { navObserver.observe(s); });

    /* ---------- Reveal on scroll ---------- */
    var revealObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("visible");
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: "0px 0px -40px 0px" });
    document.querySelectorAll(".reveal").forEach(function (el) { revealObserver.observe(el); });
  } else {
    document.querySelectorAll(".reveal").forEach(function (el) { el.classList.add("visible"); });
  }

  /* ---------- Image fallback: hide broken images, keep navy panel ---------- */
  document.querySelectorAll("img").forEach(function (img) {
    img.addEventListener("error", function () { img.style.visibility = "hidden"; });
  });

  /* ---------- "Enquire" buttons pre-select the service ---------- */
  var serviceSelect = document.getElementById("service");
  var messageBox = document.getElementById("message");
  document.querySelectorAll("[data-service]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var service = btn.getAttribute("data-service");
      serviceSelect.value = service;
      clearError(serviceSelect);
      if (!messageBox.value.trim()) {
        messageBox.value = "Hello, I would like to enquire about your " + service + " services.\n\n";
      }
      setTimeout(function () { document.getElementById("name").focus({ preventScroll: true }); }, 700);
    });
  });

  /* ---------- Contact form ---------- */
  var form = document.getElementById("contactForm");
  var statusBox = document.getElementById("formStatus");
  var submitBtn = document.getElementById("submitBtn");
  document.getElementById("formTime").value = String(Date.now());

  var rules = {
    name: function (v) {
      if (!v) return "Please enter your full name.";
      if (v.length < 2) return "Name looks too short.";
      return "";
    },
    phone: function (v) {
      if (!v) return "Please enter your phone number.";
      if (!/^\+?[0-9\s\-()]{9,20}$/.test(v)) return "Please enter a valid phone number.";
      return "";
    },
    email: function (v) {
      if (!v) return "Please enter your email address.";
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return "Please enter a valid email address.";
      return "";
    },
    service: function (v) { return v ? "" : "Please choose a service."; },
    message: function (v) {
      if (!v) return "Please write a message.";
      if (v.length < 10) return "Please tell us a little more (at least 10 characters).";
      return "";
    }
  };

  function showError(field, msg) {
    var wrap = field.closest(".field");
    wrap.classList.add("invalid");
    field.setAttribute("aria-invalid", "true");
    wrap.querySelector(".field-error").textContent = msg;
  }
  function clearError(field) {
    var wrap = field.closest(".field");
    wrap.classList.remove("invalid");
    field.removeAttribute("aria-invalid");
    wrap.querySelector(".field-error").textContent = "";
  }
  function validateField(field) {
    var msg = rules[field.name](field.value.trim());
    if (msg) { showError(field, msg); return false; }
    clearError(field);
    return true;
  }

  Object.keys(rules).forEach(function (name) {
    var field = form.elements[name];
    field.addEventListener("blur", function () { if (field.value) validateField(field); });
    field.addEventListener("input", function () {
      if (field.closest(".field").classList.contains("invalid")) validateField(field);
    });
  });

  function setStatus(type, html) {
    statusBox.className = "form-status " + type;
    statusBox.innerHTML = html;
  }

  function fallbackHtml() {
    return ' You can also reach us on <a href="' + waLink(cfg.whatsappMessage) +
      '" target="_blank" rel="noopener">WhatsApp</a> or by email at <a href="mailto:' +
      cfg.email + '">' + cfg.email + "</a>.";
  }

  function sendForm(data) {
    if (cfg.formMode === "formsubmit") {
      return fetch("https://formsubmit.co/ajax/" + cfg.email, {
        method: "POST",
        headers: { "Content-Type": "application/json", "Accept": "application/json" },
        body: JSON.stringify({
          _subject: "New website enquiry: " + data.service + " - " + data.name,
          _replyto: data.email,
          _template: "table",
          _captcha: "false",
          _honey: data.website,
          "Full Name": data.name,
          "Phone Number": data.phone,
          "Email Address": data.email,
          "Service of Interest": data.service,
          "Message": data.message
        })
      }).then(function (r) {
        return r.json().then(function (json) {
          var ok = r.ok && (json.success === true || json.success === "true");
          return { ok: ok, message: json.message || "" };
        });
      });
    }

    var body = new FormData();
    Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
    return fetch(cfg.phpEndpoint || "contact.php", {
      method: "POST",
      headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
      body: body
    }).then(function (r) {
      return r.json().then(function (json) {
        return { ok: r.ok && json.success === true, message: json.message || "", errors: json.errors || {} };
      });
    });
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    statusBox.className = "form-status";
    statusBox.innerHTML = "";

    var valid = true;
    var firstInvalid = null;
    Object.keys(rules).forEach(function (name) {
      var f = form.elements[name];
      if (!validateField(f)) {
        valid = false;
        if (!firstInvalid) firstInvalid = f;
      }
    });
    if (!valid) { firstInvalid.focus(); return; }

    var data = {
      name: form.elements.name.value.trim(),
      phone: form.elements.phone.value.trim(),
      email: form.elements.email.value.trim(),
      service: form.elements.service.value,
      message: form.elements.message.value.trim(),
      website: form.elements.website.value,
      form_time: form.elements.form_time.value
    };

    submitBtn.classList.add("loading");
    submitBtn.querySelector(".btn-label").textContent = "Sending...";

    sendForm(data)
      .then(function (res) {
        if (res.ok) {
          setStatus("success", "Thank you, " + escapeHtml(data.name.split(" ")[0]) +
            ". Your message has been sent. Our team will get back to you shortly.");
          form.reset();
          document.getElementById("formTime").value = String(Date.now());
        } else {
          if (res.errors) {
            Object.keys(res.errors).forEach(function (k) {
              if (form.elements[k]) showError(form.elements[k], res.errors[k]);
            });
          }
          setStatus("error", escapeHtml(res.message || "Sorry, your message could not be sent.") + fallbackHtml());
        }
      })
      .catch(function () {
        setStatus("error", "Sorry, your message could not be sent right now." + fallbackHtml());
      })
      .then(function () {
        submitBtn.classList.remove("loading");
        submitBtn.querySelector(".btn-label").textContent = "Send Message";
      });
  });

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
})();
