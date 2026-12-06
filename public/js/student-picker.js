/*
 * Student picker for the violation report form.
 * Search /students/search as you type, add as many students as needed (up to the
 * limit in data-max) and list them. Each chosen student adds a hidden
 * student_ids[] input, so one report is created for every one of them.
 * Everything is built with textContent, so student names can never inject HTML.
 */
(function () {
    'use strict';

    var root = document.getElementById('student-picker');
    if (!root) return;

    var searchUrl = root.dataset.searchUrl;
    var max = parseInt(root.dataset.max, 10) || 20;
    var input = document.getElementById('student-search');
    var results = document.getElementById('student-results');
    var statusEl = document.getElementById('student-status');
    var searchWrap = document.getElementById('student-search-wrap');
    var chosenList = document.getElementById('student-chosen');
    var countEl = document.getElementById('student-count');

    var chosen = []; // student objects, in the order they were added
    var timer = null;
    var controller = null;

    function meta(s) {
        var parts = [s.student_number, s.course, s.year_level];
        if (s.section) parts.push(s.section);
        return parts.join(' · ');
    }

    function isChosen(id) {
        return chosen.some(function (s) { return Number(s.id) === Number(id); });
    }

    function renderChosen() {
        chosenList.replaceChildren();

        chosen.forEach(function (s) {
            var row = document.createElement('div');
            row.className = 'list-group-item d-flex justify-content-between align-items-center gap-2 bg-light';

            var text = document.createElement('div');
            var name = document.createElement('div');
            name.className = 'fw-semibold';
            name.textContent = s.full_name;
            var info = document.createElement('div');
            info.className = 'small text-muted';
            info.textContent = meta(s);
            text.appendChild(name);
            text.appendChild(info);

            var field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'student_ids[]';
            field.value = s.id;

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-sm btn-outline-secondary flex-shrink-0';
            remove.setAttribute('aria-label', 'Remove ' + s.full_name);
            remove.textContent = 'Remove';
            remove.addEventListener('click', function () {
                chosen = chosen.filter(function (item) { return Number(item.id) !== Number(s.id); });
                update();
                input.focus();
            });

            row.appendChild(text);
            row.appendChild(field);
            row.appendChild(remove);
            chosenList.appendChild(row);
        });

        chosenList.classList.toggle('d-none', chosen.length === 0);
        countEl.classList.toggle('d-none', chosen.length === 0);
        countEl.textContent = chosen.length + (chosen.length === 1 ? ' student' : ' students') +
            ' selected' + (chosen.length > 1 ? ' — a separate report will be created for each.' : '.');
    }

    function update() {
        renderChosen();
        var full = chosen.length >= max;
        searchWrap.classList.toggle('d-none', full);
        if (full) {
            statusEl.textContent = '';
            results.replaceChildren();
        }
    }

    function add(s) {
        if (isChosen(s.id) || chosen.length >= max) return;
        chosen.push(s);
        results.replaceChildren();
        statusEl.textContent = '';
        input.value = '';
        update();
        input.focus();
    }

    function render(list) {
        results.replaceChildren();

        if (!list.length) {
            statusEl.textContent = 'No matching students.';
            return;
        }

        statusEl.textContent = '';
        list.forEach(function (s) {
            var already = isChosen(s.id);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action' + (already ? ' disabled' : '');
            btn.disabled = already;

            var name = document.createElement('div');
            name.className = 'fw-semibold';
            name.textContent = s.full_name + (already ? ' (already added)' : '');

            var info = document.createElement('div');
            info.className = 'small text-muted';
            info.textContent = meta(s);

            btn.appendChild(name);
            btn.appendChild(info);
            btn.addEventListener('click', function () { add(s); });
            results.appendChild(btn);
        });
    }

    function search() {
        var q = input.value.trim();

        if (q.length < 2) {
            results.replaceChildren();
            statusEl.textContent = '';
            return;
        }

        if (controller) controller.abort();
        controller = new AbortController();
        statusEl.textContent = 'Searching…';

        fetch(searchUrl + '?q=' + encodeURIComponent(q), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: controller.signal
        })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(render)
            .catch(function (err) {
                if (err.name === 'AbortError') return;
                results.replaceChildren();
                statusEl.textContent = 'Search failed. Reload the page and try again.';
            });
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });

    // Pressing Enter in the search box must not submit the whole report form.
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') e.preventDefault();
    });

    // Close the result list when clicking elsewhere.
    document.addEventListener('click', function (e) {
        if (!root.contains(e.target)) results.replaceChildren();
    });

    // Students already chosen (coming from a profile, or the form redisplayed after an error).
    try {
        var initial = JSON.parse(root.dataset.initial || '[]');
        if (Array.isArray(initial)) {
            initial.slice(0, max).forEach(function (s) {
                if (s && s.id && !isChosen(s.id)) chosen.push(s);
            });
        }
    } catch (e) { /* ignore malformed data */ }

    update();
})();