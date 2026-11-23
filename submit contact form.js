
const contactForm = document.getElementById('contact-form');
  if (contactForm) {
    contactForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const form = e.target;
      const formData = new FormData(form);
      const responseEl = document.getElementById('form-response');
      try {
        const res = await fetch('/submit.php', {
          method: 'POST',
          body: formData,
        });
        const text = await res.text();
        const modal = document.getElementById('form-success-modal');
        if (res.ok) {
          // Success – show message, reset form, auto-fade after 7s.
          document.getElementById('form-success-text').innerText = text;
          modal.classList.remove('is-fading');
          modal.hidden = false;
          form.reset();
          setTimeout(function () {
            modal.classList.add('is-fading');
            setTimeout(function () {
              modal.hidden = true;
              modal.classList.remove('is-fading');
            }, 600);
          }, 7000);
        } else if (res.status === 403) {
          // Blocked – show the block message in the modal and leave it up.
          document.getElementById('form-success-text').innerText = text;
          modal.classList.remove('is-fading');
          modal.hidden = false;
        } else {
          responseEl.innerText = text;
        }
      } catch (err) {
        responseEl.innerText = 'Sorry, something went wrong. Please email me directly.';
      }
    });
  }
