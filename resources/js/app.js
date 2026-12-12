import 'bootstrap/js/dist/offcanvas';
import './photo-upload';
import './review';

// Password fields: the eye button shows or hides what was typed.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-reveal]');
    if (!button) {
        return;
    }
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(show));
    button.title = show ? 'Hide password' : 'Show password';
    input.focus();
});

// A shown password is hidden again before the form is sent, so the browser treats it as a password.
document.addEventListener('submit', (event) => {
    event.target.querySelectorAll?.('[data-reveal][aria-pressed=true]').forEach((button) => button.click());
}, true);

// Forms: ask first when <form data-confirm="Question?">, then show that the button is working.
// A form that is on its way is not sent twice.
const dialog = document.getElementById('confirm');

const ask = (form, button) => {
    dialog.querySelector('p').textContent = form.dataset.confirm;
    dialog.querySelector('[value=yes]').textContent = button.textContent.trim();
    dialog.returnValue = 'no';
    dialog.addEventListener('close', () => {
        if (dialog.returnValue === 'yes') {
            form.dataset.confirmed = 'yes';
            form.requestSubmit(button);
        }
    }, { once: true });
    dialog.showModal();
};

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.method === 'dialog') {
        return;
    }
    if (form.dataset.sent) {
        event.preventDefault();
    } else if (form.dataset.confirm && !form.dataset.confirmed) {
        event.preventDefault();
        ask(form, event.submitter ?? form.querySelector('[type=submit]'));
    } else if (form.method === 'post') {
        form.dataset.sent = 'yes';
        event.submitter?.classList.add('busy');
        event.submitter?.setAttribute('aria-busy', 'true');
    }
});

// Back button: the browser may show the page exactly as it was left.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form[data-sent]').forEach((form) => {
            delete form.dataset.sent;
            delete form.dataset.confirmed;
        });
        document.querySelectorAll('.busy').forEach((button) => {
            button.classList.remove('busy');
            button.removeAttribute('aria-busy');
        });
        document.querySelectorAll('[data-fades]').forEach((note) => note.remove());
    }
});

// "Saved" messages leave after a while, but not while someone is reading them.
document.querySelectorAll('[data-fades]').forEach((note) => {
    let timer;
    const wait = () => {
        timer = setTimeout(() => {
            note.classList.add('leaving');
            setTimeout(() => note.remove(), 300);
        }, 6000);
    };
    note.addEventListener('mouseenter', () => clearTimeout(timer));
    note.addEventListener('mouseleave', wait);
    wait();
});

// The whole row of a list opens its record, not only the link in it.
document.addEventListener('click', (event) => {
    const row = event.target.closest('table.linked tbody tr');
    if (row && !event.target.closest('a, button') && !getSelection().toString()) {
        row.querySelector('a, button').click();
    }
});

// Report print page: open the print window once the page is ready.
if (document.body.hasAttribute('data-print')) {
    window.addEventListener('load', () => window.print());
    document.querySelector('[data-print-again]').addEventListener('click', () => window.print());
}
