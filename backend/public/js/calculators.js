const form = document.getElementById('calculator-form');

if (form) {
    const result = document.getElementById('calculator-result');
    const resultValues = document.getElementById('calculator-result-values');
    const formula = document.getElementById('calculator-formula');
    const error = document.getElementById('calculator-error');
    const numberFormat = new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 });
    const dateFormat = new Intl.DateTimeFormat(undefined, { dateStyle: 'long', timeZone: 'UTC' });

    const value = name => form.elements.namedItem(name)?.value ?? '';
    const number = name => Number(value(name));
    const date = name => {
        const parts = value(name).split('-').map(Number);
        if (parts.length !== 3 || parts.some(part => !Number.isInteger(part))) return null;
        const parsed = new Date(0);
        parsed.setUTCHours(0, 0, 0, 0);
        parsed.setUTCFullYear(parts[0], parts[1] - 1, parts[2]);
        return parsed.toISOString().slice(0, 10) === value(name) ? parsed : null;
    };
    const dateText = dateValue => dateFormat.format(dateValue);
    const daysBetween = (first, second) => Math.round((second - first) / 86400000);
    const daysInMonth = (year, month) => new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
    const addCalendarMonths = (dateValue, months) => {
        const year = dateValue.getUTCFullYear();
        const month = dateValue.getUTCMonth() + months;
        const day = Math.min(dateValue.getUTCDate(), daysInMonth(year, month));
        return new Date(Date.UTC(year, month, day));
    };
    const completeMonthsBetween = (start, end) => {
        let months = (end.getUTCFullYear() - start.getUTCFullYear()) * 12 + end.getUTCMonth() - start.getUTCMonth();
        if (addCalendarMonths(start, months) > end) months -= 1;
        return months;
    };
    const resultRows = rows => {
        resultValues.replaceChildren();
        rows.forEach(([label, output]) => {
            const item = document.createElement('div');
            const term = document.createElement('dt');
            const definition = document.createElement('dd');
            term.textContent = label;
            definition.textContent = output;
            item.append(term, definition);
            resultValues.append(item);
        });
    };
    const formatNumber = valueToFormat => {
        if (!Number.isFinite(valueToFormat)) throw new Error('The result is outside the supported number range. Check the values and try again.');
        return numberFormat.format(valueToFormat);
    };

    function calculate() {
        const task = form.dataset.calculator;

        if (task === 'age_calculator') {
            const birth = date('birth_date');
            const asOf = date('as_of');
            if (!birth || !asOf || asOf < birth) throw new Error('Choose a valid date of birth and an “Age on” date on or after it.');
            const totalMonths = completeMonthsBetween(birth, asOf);
            const anchorDate = addCalendarMonths(birth, totalMonths);
            const years = Math.floor(totalMonths / 12);
            const months = totalMonths % 12;
            const days = daysBetween(anchorDate, asOf);
            resultRows([
                ['Age', `${years} years, ${months} months, ${days} days`],
                ['Date of birth', dateText(birth)],
                ['Age calculated on', dateText(asOf)],
                ['Total elapsed days', formatNumber(daysBetween(birth, asOf))],
            ]);
            formula.textContent = 'Age is counted in complete calendar years, months, and days.';
            return;
        }

        if (task === 'date_difference_calculator') {
            const first = date('start_date');
            const second = date('end_date');
            if (!first || !second) throw new Error('Choose two valid dates.');
            const start = first <= second ? first : second;
            const end = first <= second ? second : first;
            const totalDays = daysBetween(start, end);
            const months = completeMonthsBetween(start, end);
            resultRows([
                ['Elapsed days', formatNumber(totalDays)],
                ['Full weeks', `${Math.floor(totalDays / 7)} weeks, ${totalDays % 7} days`],
                ['Complete calendar months', formatNumber(months)],
                ['Date range', `${dateText(start)} – ${dateText(end)}`],
            ]);
            formula.textContent = 'Elapsed days count the start date as day zero. The calendar-month value counts complete months.';
            return;
        }

        if (task === 'days_calculator') {
            const start = date('start_date');
            const days = number('days');
            if (!start || !Number.isSafeInteger(days) || days < 0 || days > 3650000) throw new Error('Enter a valid date and a whole number of days from 0 to 3,650,000.');
            const direction = value('direction') === 'subtract' ? -1 : 1;
            const output = new Date(start.getTime() + direction * days * 86400000);
            if (Number.isNaN(output.getTime())) throw new Error('That date is outside the supported range.');
            resultRows([['Resulting date', dateText(output)], ['Starting date', dateText(start)], ['Days', `${direction < 0 ? 'Subtracted' : 'Added'}: ${formatNumber(days)}`]]);
            formula.textContent = `${dateText(start)} ${direction < 0 ? 'minus' : 'plus'} ${formatNumber(days)} calendar days.`;
            return;
        }

        if (task === 'percentage_calculator') {
            const first = number('first_value');
            const second = number('second_value');
            let answer;
            let description;
            let expression;
            if (value('mode') === 'of') {
                answer = first / 100 * second;
                description = `${formatNumber(first)}% of ${formatNumber(second)}`;
                expression = `${formatNumber(first)} ÷ 100 × ${formatNumber(second)}`;
            } else if (value('mode') === 'is') {
                if (second === 0) throw new Error('The whole value must not be zero for this calculation.');
                answer = first / second * 100;
                description = `${formatNumber(first)} is what percent of ${formatNumber(second)}`;
                expression = `${formatNumber(first)} ÷ ${formatNumber(second)} × 100`;
            } else {
                if (first === 0) throw new Error('The starting value must not be zero to calculate percentage change.');
                answer = (second - first) / Math.abs(first) * 100;
                description = `Change from ${formatNumber(first)} to ${formatNumber(second)}`;
                expression = `(${formatNumber(second)} − ${formatNumber(first)}) ÷ |${formatNumber(first)}| × 100`;
            }
            resultRows([['Result', `${formatNumber(answer)}${value('mode') === 'of' ? '' : '%'}`], ['Calculation', description]]);
            formula.textContent = expression;
            return;
        }

        if (task === 'gst_calculator' || task === 'vat_calculator') {
            const amount = number('amount');
            const rate = number('rate');
            const ratio = rate / 100;
            const inclusive = value('price_mode') === 'inclusive';
            const tax = inclusive ? (ratio === 0 ? 0 : amount * ratio / (1 + ratio)) : amount * ratio;
            const base = inclusive ? amount - tax : amount;
            const total = inclusive ? amount : amount + tax;
            const label = task === 'gst_calculator' ? 'GST' : 'VAT';
            resultRows([[`${label} amount`, formatNumber(tax)], [inclusive ? 'Price before tax' : 'Price before tax', formatNumber(base)], ['Price including tax', formatNumber(total)]]);
            formula.textContent = inclusive
                ? `${label} included = gross amount × rate ÷ (100 + rate).`
                : `${label} = amount × rate ÷ 100. The rate used was ${formatNumber(rate)}%.`;
            return;
        }

        if (task === 'discount_calculator') {
            const price = number('price');
            const discountRate = number('discount');
            const taxRate = number('tax_rate');
            if (discountRate > 100) throw new Error('Discount must be between 0% and 100%.');
            const savings = price * discountRate / 100;
            const salePrice = price - savings;
            const tax = salePrice * taxRate / 100;
            resultRows([
                ['You save', formatNumber(savings)],
                ['Price after discount', formatNumber(salePrice)],
                ['Estimated tax', formatNumber(tax)],
                ['Estimated total', formatNumber(salePrice + tax)],
            ]);
            formula.textContent = `Savings = ${formatNumber(price)} × ${formatNumber(discountRate)}%`;
            return;
        }

        if (task === 'emi_calculator' || task === 'loan_calculator') {
            const principal = number('principal');
            const annualRate = number('annual_rate');
            const months = Math.round(number('years') * 12);
            if (months < 1 || months > 12000) throw new Error('Enter a loan term between 1 month and 1,000 years.');
            const monthlyRate = annualRate / 1200;
            const payment = monthlyRate === 0
                ? principal / months
                : principal * monthlyRate * ((1 + monthlyRate) ** months) / (((1 + monthlyRate) ** months) - 1);
            const total = payment * months;
            resultRows([
                ['Estimated monthly payment', formatNumber(payment)],
                ['Number of payments', formatNumber(months)],
                ['Total repayment', formatNumber(total)],
                ['Total interest', formatNumber(total - principal)],
            ]);
            formula.textContent = 'Fixed-rate estimate using monthly payments and a reducing principal balance. Fees and lender-specific terms are not included.';
            return;
        }

        if (task === 'compound_interest_calculator') {
            const principal = number('principal');
            const annualRate = number('annual_rate') / 100;
            const years = number('years');
            const frequency = number('frequency');
            const monthlyContribution = number('monthly_contribution');
            if (years > 1000) throw new Error('Enter a time period of 1,000 years or less.');
            const months = Math.floor(years * 12);
            const effectiveAnnualRate = (1 + annualRate / frequency) ** frequency - 1;
            const monthlyRate = (1 + effectiveAnnualRate) ** (1 / 12) - 1;
            const growth = monthlyRate === 0 ? 1 : ((1 + monthlyRate) ** months - 1) / monthlyRate;
            const balance = principal * ((1 + monthlyRate) ** months) + monthlyContribution * growth;
            const contributions = principal + monthlyContribution * months;
            resultRows([
                ['Estimated future value', formatNumber(balance)],
                ['Starting amount', formatNumber(principal)],
                ['Total contributions', formatNumber(contributions)],
                ['Estimated interest earned', formatNumber(balance - contributions)],
            ]);
            formula.textContent = 'Estimate assumes a fixed annual rate and monthly contributions made at the end of each month. Actual returns are not guaranteed.';
            return;
        }

        if (task === 'simple_interest_calculator') {
            const principal = number('principal');
            const annualRate = number('annual_rate');
            const years = number('years');
            const interest = principal * (annualRate / 100) * years;
            resultRows([
                ['Simple interest', formatNumber(interest)],
                ['Principal amount', formatNumber(principal)],
                ['Total amount', formatNumber(principal + interest)],
                ['Time period', `${formatNumber(years)} years`],
            ]);
            formula.textContent = 'Simple interest = principal × annual rate × time in years.';
            return;
        }

        throw new Error('This calculator is not available yet.');
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        error.hidden = true;
        if (!form.reportValidity()) return;
        try {
            calculate();
            result.hidden = false;
            result.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (exception) {
            error.textContent = exception instanceof Error ? exception.message : 'Check the values and try again.';
            error.hidden = false;
            result.hidden = true;
        }
    });

    form.addEventListener('reset', () => {
        result.hidden = true;
        error.hidden = true;
    });

    const mode = form.elements.namedItem('mode');
    if (mode) {
        const updatePercentageLabels = () => {
            const firstLabel = form.querySelector('[data-field-label="first_value"]');
            const secondLabel = form.querySelector('[data-field-label="second_value"]');
            if (mode.value === 'is') {
                firstLabel.textContent = 'Part (X)';
                secondLabel.textContent = 'Whole (Y)';
            } else if (mode.value === 'change') {
                firstLabel.textContent = 'Starting value (X)';
                secondLabel.textContent = 'New value (Y)';
            } else {
                firstLabel.textContent = 'Percentage (%)';
                secondLabel.textContent = 'Value (Y)';
            }
        };
        mode.addEventListener('change', updatePercentageLabels);
        updatePercentageLabels();
    }
}
