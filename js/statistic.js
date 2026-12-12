(() => {
    const form = document.getElementById('statisticForm');
    const status = form.querySelector('[role=status]');
    const results = document.getElementById('et-results');
    const button = form.querySelector('button');
    const select = form.elements.arrayLog;
    const number = value => value.toLocaleString('ru-RU', {maximumFractionDigits: 3});
    function time(seconds) {
        if (seconds == null) return 'Нет данных';
        const hours = Math.floor(seconds / 3600);
        const minutes = Math.floor(seconds / 60) % 60;
        return (hours ? hours + ' ч ' : '') + (hours || minutes ? minutes + ' мин ' : '') +
            number(seconds % 60) + ' с';
    }
    function bar(parent, label, value, max, caption, percentage) {
        const row = document.createElement('div');
        row.className = 'et-bin';
        const track = document.createElement('div');
        track.className = 'et-track';
        track.setAttribute('aria-hidden', 'true');
        const fill = document.createElement('div');
        fill.style.width = (max ? 100 * value / max : 0) + '%';
        track.append(fill);
        for (const text of [label, caption, percentage]) {
            if (text === undefined) continue;
            const item = document.createElement('span');
            item.textContent = text;
            row.append(item);
        }
        row.firstChild.after(track);
        parent.append(row);
    }
    function render(data) {
        const put = (id, value) => { results.querySelector(id).textContent = value; };
        put('#et-count', number(data.resultCount));
        put('#et-duration', time(data.duration));
        put('#et-total', time(data.totalSeconds));
        const summary = results.querySelector('#et-summary');
        const bins = results.querySelector('#et-bins');
        summary.replaceChildren();
        bins.replaceChildren();
        const max = Math.max(data.averageValue, data.standardDeviation);
        bar(summary, 'Среднее', data.averageValue, max, number(data.averageValue) + ' с');
        bar(summary, 'Отклонение', data.standardDeviation, max,
            data.resultCount > 1 ? number(data.standardDeviation) + ' с' : '—');
        const limits = [0, .2, .3, .4, .5, .6, .7, .8, .9, 1, 1.5, 2];
        const key = i => String(i + 1).padStart(2, '0');
        const counts = limits.map((_, i) => data['workingTime_' + key(i)]);
        const peak = Math.max(...counts);
        limits.forEach((start, i) => {
            const label = i === limits.length - 1 ? '≥ 2' : number(start) + '–' + number(limits[i + 1]);
            bar(bins, label, counts[i], peak, number(counts[i]), number(data['frequencyRange_' + key(i)]) + ' %');
        });
        results.hidden = false;
    }
    select.onchange = () => {
        results.hidden = true;
        status.textContent = '';
    };
    form.onsubmit = async event => {
        event.preventDefault();
        const body = new FormData(form);
        button.disabled = select.disabled = true;
        results.hidden = true;
        status.textContent = 'Обрабатываем журнал…';
        try {
            const response = await fetch(form.action, {method: 'POST', body});
            if (!response.ok) throw Error();
            const data = await response.json();
            if (!data.resultCount) {
                status.textContent = 'В журнале нет корректных записей о времени выполнения.';
                return;
            }
            render(data);
            status.textContent = data.duration == null
                ? 'Время мониторинга недоступно. Проверьте пары отметок начала и окончания.'
                : 'Время мониторинга рассчитано по парам отметок начала и окончания.';
        } catch {
            status.textContent = 'Не удалось получить статистику. Попробуйте ещё раз.';
        } finally {
            button.disabled = select.disabled = false;
        }
    };
})();
