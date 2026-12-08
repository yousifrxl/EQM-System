import 'bootstrap/js/dist/collapse';
import './photo-upload';
import './review';

// Ask before actions that are hard to undo: <form data-confirm="Question?">
document.addEventListener('submit', (event) => {
    const question = event.target.dataset.confirm;
    if (question && !window.confirm(question)) {
        event.preventDefault();
    }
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
