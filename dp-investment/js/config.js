/* =========================================================
   D&P Investment Company — Site settings
   Edit the values below to update contact details everywhere
   on the website (phone links, email links, WhatsApp buttons).
   ========================================================= */
window.SITE_CONFIG = {
  // Phone in international format, digits only after the "+"
  phone: "+250786325055",
  // How the phone number is shown to visitors
  phoneDisplay: "+250 786 325 055",

  email: "dujeanpaul477@gmail.com",
  location: "Rwanda",

  // WhatsApp number: digits only, no "+" or spaces
  whatsappNumber: "250786325055",

  // Default WhatsApp message (floating button and contact section)
  whatsappMessage: "Hello D&P Investment Company, I would like to know more about your services. Please get in touch with me.",

  // Message used by service-specific WhatsApp buttons.
  // {service} is replaced with the service name.
  whatsappServiceMessage: "Hello D&P Investment Company, I am interested in your {service} services. Please get in touch with me with more information.",

  /* Contact form delivery
     "php"        -> sends through contact.php (needs PHP hosting, e.g. cPanel)
     "formsubmit" -> sends through FormSubmit.co (works on any hosting, even
                     static hosts like GitHub Pages or Netlify). The first
                     message triggers an activation email to the address
                     below; click the link in it once and all later
                     enquiries arrive normally. */
  formMode: "formsubmit",
  phpEndpoint: "contact.php"
};
