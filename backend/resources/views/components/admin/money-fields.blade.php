<label class="admin-field">Currency
    <select name="currency">
        @foreach(['AED', 'USD', 'EUR', 'GBP'] as $currency)
            <option value="{{ $currency }}">{{ $currency }}</option>
        @endforeach
    </select>
</label>
<label class="admin-field">Amount<input type="number" name="amount" min="0.01" max="100000000" step="0.01" required></label>
