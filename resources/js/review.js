// Shows the suggested priority for the chosen impact and fills it in until the officer picks one.
const impact = document.querySelector('[data-suggestions]');
if (impact) {
    const suggestions = JSON.parse(impact.dataset.suggestions);
    const priority = document.getElementById('priority');
    const hint = document.getElementById('suggested-priority');
    let chosenByOfficer = priority.value !== '';

    const update = () => {
        const suggestion = suggestions[impact.value];
        hint.hidden = !suggestion;
        hint.querySelector('strong').textContent = suggestion ?? '';
        if (suggestion && !chosenByOfficer) {
            priority.value = suggestion;
        }
    };
    priority.addEventListener('change', () => { chosenByOfficer = priority.value !== ''; });
    impact.addEventListener('change', update);
    update();
}
