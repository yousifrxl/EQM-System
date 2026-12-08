import 'bootstrap/js/dist/collapse';
import 'bootstrap/js/dist/dropdown';
import 'bootstrap/js/dist/offcanvas';
import './photo-upload';
import './review';

// Ask before actions that are hard to undo: <form data-confirm="Question?">
document.addEventListener('submit', (event) => {
    const question = event.target.dataset.confirm;
    if (question && !window.confirm(question)) {
        event.preventDefault();
    }
});

// Report print page: open the print window once the page is ready.
if (document.body.hasAttribute('data-print')) {
    window.addEventListener('load', () => window.print());
    document.querySelector('[data-print-again]').addEventListener('click', () => window.print());
}
