const { series, previous, labels } = JSON.parse(document.querySelector('#analytics-series').textContent);
const dates = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', timeZone: 'UTC' });
const number = new Intl.NumberFormat();

function dateLabel(day) {
    return dates.format(new Date(day + 'T00:00:00Z'));
}

function tickStep(maximum) {
    const target = Math.max(1, maximum / 4);
    const magnitude = 10 ** Math.floor(Math.log10(target));
    return [1, 2, 5, 10].find(step => step * magnitude >= target) * magnitude;
}

for (const panel of document.querySelectorAll('[data-analytics-chart]')) {
    const names = labels[panel.dataset.analyticsChart];
    const buttons = Array.from(panel.querySelectorAll('[data-chart-metric]'));
    const comparison = panel.querySelector('[data-chart-compare]');
    const canvas = panel.querySelector('canvas');
    const output = panel.querySelector('output');
    const ctx = canvas.getContext('2d');
    if (!ctx) continue;

    let metric = buttons[0].dataset.chartMetric;
    let selected = null;
    let geometry;

    function draw() {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        const scale = Math.min(2, window.devicePixelRatio || 1);
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        ctx.setTransform(scale, 0, 0, scale, 0, 0);

        const showPrevious = comparison?.checked && previous !== null;
        const values = series.map(day => day[metric]);
        const earlier = showPrevious ? previous.map(day => day[metric]) : [];
        const recorded = [...values, ...earlier].filter(Number.isFinite);
        output.textContent = '';
        if (recorded.length === 0) {
            geometry = null;
            ctx.fillStyle = '#5e5771';
            ctx.font = '13px system-ui';
            ctx.textAlign = 'center';
            ctx.fillText('No data for this metric in this period.', width / 2, height / 2);
            return;
        }

        const maximum = Math.max(1, ...recorded);
        const step = tickStep(maximum);
        const upper = Math.max(step, Math.ceil(maximum / step) * step);
        ctx.font = '11px system-ui';
        const left = 10 + ctx.measureText(number.format(upper)).width;
        const right = Math.max(left + 1, width - 14);
        const top = 10;
        const bottom = height - 28;
        const x = index => series.length === 1 ? (left + right) / 2 : left + index / (series.length - 1) * (right - left);
        const y = value => bottom - (value / upper) * (bottom - top);
        geometry = { left, right };

        ctx.textBaseline = 'middle';
        ctx.textAlign = 'right';
        for (let value = 0; value <= upper; value += step) {
            const row = y(value);
            ctx.strokeStyle = '#e8e3f0';
            ctx.beginPath();
            ctx.moveTo(left, row);
            ctx.lineTo(right, row);
            ctx.stroke();
            ctx.fillStyle = '#5e5771';
            ctx.fillText(number.format(value), left - 6, row);
        }

        const ticks = Math.max(2, Math.min(series.length, width >= 600 ? 7 : 3));
        ctx.fillStyle = '#5e5771';
        for (let i = 0; i < ticks; i++) {
            const index = Math.round(i * (series.length - 1) / (ticks - 1));
            ctx.textAlign = series.length === 1 ? 'center' : (i === 0 ? 'left' : i === ticks - 1 ? 'right' : 'center');
            ctx.fillText(dateLabel(series[index].day), x(index), bottom + 16);
            if (series.length === 1) break;
        }

        function line(data, color, dash = []) {
            ctx.beginPath();
            ctx.strokeStyle = color;
            ctx.fillStyle = color;
            ctx.lineWidth = 2;
            ctx.setLineDash(dash);
            let last = null;
            const isolated = [];
            data.forEach((value, index) => {
                if (value === null) {
                    last = null;
                    return;
                }
                if (last === null) {
                    ctx.moveTo(x(index), y(value));
                    if (data[index + 1] == null) isolated.push([index, value]);
                } else {
                    ctx.lineTo(x(index), y(value));
                }
                last = value;
            });
            ctx.stroke();
            ctx.setLineDash([]);
            ctx.lineWidth = 1;
            for (const [index, value] of isolated) {
                ctx.beginPath();
                ctx.arc(x(index), y(value), 3, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        if (showPrevious) line(earlier, '#14745d', [6, 4]);
        line(values, '#5533d4');

        if (selected !== null) {
            ctx.strokeStyle = '#aaa1bd';
            ctx.beginPath();
            ctx.moveTo(x(selected), top);
            ctx.lineTo(x(selected), bottom);
            ctx.stroke();
            const value = values[selected];
            if (value !== null) {
                ctx.fillStyle = '#5533d4';
                ctx.beginPath();
                ctx.arc(x(selected), y(value), 4, 0, Math.PI * 2);
                ctx.fill();
            }
            const today = dateLabel(series[selected].day);
            const current = value === null ? 'No data' : number.format(value);
            const earlierValue = earlier[selected];
            const earlierText = showPrevious
                ? ` · ${dateLabel(previous[selected].day)} (previous): ${earlierValue === null ? 'No data' : number.format(earlierValue)}`
                : '';
            output.textContent = `${names[metric]} · ${today}: ${current}${earlierText}`;
        } else if (showPrevious) {
            output.textContent = 'Purple: selected period · Dashed green: previous period';
        }
    }

    for (const button of buttons) {
        button.addEventListener('click', () => {
            metric = button.dataset.chartMetric;
            for (const option of buttons) {
                option.setAttribute('aria-pressed', String(option === button));
            }
            draw();
        });
    }
    comparison?.addEventListener('change', draw);
    canvas.addEventListener('pointermove', event => {
        if (!geometry) return;
        const position = (event.clientX - canvas.getBoundingClientRect().left - geometry.left) / (geometry.right - geometry.left);
        const index = Math.min(series.length - 1, Math.max(0, Math.round(position * (series.length - 1))));
        if (index !== selected) {
            selected = index;
            draw();
        }
    });
    canvas.addEventListener('pointerleave', () => { selected = null; draw(); });
    canvas.addEventListener('keydown', event => {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key) || !geometry) return;
        event.preventDefault();
        selected = {
            Home: 0,
            End: series.length - 1,
            ArrowLeft: Math.max(0, (selected ?? 1) - 1),
            ArrowRight: Math.min(series.length - 1, (selected ?? -1) + 1),
        }[event.key];
        draw();
    });
    new ResizeObserver(draw).observe(canvas);
    draw();
}
