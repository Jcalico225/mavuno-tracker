// Mavuno Tracker - script.js
// Part 1: validation | Part 2: add/remove produce items | Part 3: live totals

const form = document.getElementById('harvestForm');
const container = document.getElementById('itemsContainer');
const grandTotal = document.getElementById('grandTotal');
const dateInput = document.getElementById('harvest_date');
const phoneInput = document.getElementById('phone');

// Today's date as YYYY-MM-DD, used to block future harvest dates
const now = new Date();
const today = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
  .toISOString().split('T')[0];
dateInput.max = today;

// ---------- PART 1: VALIDATION ----------

// Returns an error message for a field, or '' if the field is fine
function getMessage(el) {
  const value = el.value.trim();
  // Names like items[2][quantity] are reduced to just "quantity"
  const itemMatch = el.name.match(/^items\[\d+\]\[(\w+)\]$/);
  const key = itemMatch ? itemMatch[1] : el.name;

  switch (key) {
    case 'farmer_name':
      if (value === '') return "Please enter the farmer's name.";
      if (value.length < 2) return 'The name is too short.';
      if (!/^[A-Za-z][A-Za-z\s'.-]*$/.test(value))
        return 'Use letters, spaces, apostrophes, dots or hyphens only.';
      return '';
    case 'phone':
      if (value !== '' && !/^(07|01)\d{8}$/.test(value))
        return 'Enter 10 digits starting with 07 or 01, e.g. 0712345678.';
      return '';
    case 'plot_name':
      if (value === '') return 'Please enter the plot name.';
      if (!/^[A-Za-z0-9\s'-]{1,50}$/.test(value))
        return 'Use letters, numbers, spaces or hyphens only.';
      return '';
    case 'harvest_date':
      if (value === '') return 'Please choose the harvest date.';
      if (value > today) return 'The harvest date cannot be in the future.';
      return '';
    case 'produce_type':
      return value === '' ? 'Please choose the produce.' : '';
    case 'unit':
      return value === '' ? 'Please choose a unit.' : '';
    case 'quality_grade':
      return value === '' ? 'Please choose a quality grade.' : '';
    case 'quantity':
      if (value === '') return 'Please enter the quantity.';
      if (Number(value) <= 0) return 'Quantity must be more than zero.';
      return '';
    case 'price_per_unit':
      if (value === '') return 'Please enter the price per unit.';
      if (Number(value) < 0) return 'Price cannot be negative.';
      return '';
    default:
      return '';
  }
}

// Shows or clears the error under a field. Returns true if the field is valid
function validate(el) {
  const message = getMessage(el);
  const box = el.closest('.field').querySelector('.error');
  box.textContent = message;
  el.classList.toggle('invalid', message !== '');
  return message === '';
}

// Checkboxes, the notes box and unnamed elements need no validation
const skip = el => el.type === 'checkbox' || el.name === 'notes' || !el.name;

// Check everything when the form is submitted
form.addEventListener('submit', e => {
  let allValid = true;
  let firstBad = null;
  form.querySelectorAll('input, select, textarea').forEach(el => {
    if (skip(el)) return;
    if (!validate(el)) {
      allValid = false;
      if (!firstBad) firstBad = el;
    }
  });
  if (!allValid) {
    e.preventDefault();   // stop the form from being sent
    firstBad.focus();     // jump to the first problem
  }
});

// Check a field when the user leaves it
form.addEventListener('focusout', e => {
  if (!skip(e.target)) validate(e.target);
});

// While typing: recheck fields already marked wrong, and update totals
form.addEventListener('input', e => {
  if (e.target.classList.contains('invalid')) validate(e.target);
  updateTotals();
});

// The phone box accepts digits only
phoneInput.addEventListener('input', () => {
  phoneInput.value = phoneInput.value.replace(/\D/g, '');
});

// ---------- PART 2: ADD AND REMOVE PRODUCE ITEMS ----------

// Keep a clean copy of the first item to clone later
const template = container.firstElementChild.cloneNode(true);
let nextIndex = 1;

// Gives a cloned item new ids and names (items[1][...], items[2][...])
function reindex(item, i) {
  item.querySelectorAll('[id]').forEach(el => {
    el.id = el.id.replace(/_\d+$/, '_' + i);
  });
  item.querySelectorAll('label[for]').forEach(l => {
    l.htmlFor = l.htmlFor.replace(/_\d+$/, '_' + i);
  });
  item.querySelectorAll('[name]').forEach(el => {
    el.name = el.name.replace(/items\[\d+\]/, 'items[' + i + ']');
  });
}

// Renumbers the headings: Item 1, Item 2, ...
function renumber() {
  container.querySelectorAll('.item').forEach((item, n) => {
    item.querySelector('h3').textContent = 'Item ' + (n + 1);
  });
}

document.getElementById('addItem').addEventListener('click', () => {
  const item = template.cloneNode(true);
  reindex(item, nextIndex++);

  const removeBtn = document.createElement('button');
  removeBtn.type = 'button';
  removeBtn.className = 'remove-item';
  removeBtn.textContent = 'Remove this item';
  item.appendChild(removeBtn);

  container.appendChild(item);
  renumber();
  item.querySelector('select').focus();
});

// One listener on the container handles every Remove button
container.addEventListener('click', e => {
  if (e.target.classList.contains('remove-item')) {
    e.target.closest('.item').remove();
    renumber();
    updateTotals();
  }
});

// Suggest a sensible unit when produce is chosen
const suggestedUnit = {
  Maize: 'bags', Beans: 'bags', Potatoes: 'bags',
  Tomatoes: 'crates', Eggs: 'trays', Milk: 'litres',
  Kales: 'kg', Cabbages: 'kg'
};
container.addEventListener('change', e => {
  if (e.target.name.endsWith('[produce_type]')) {
    const unit = e.target.closest('.item').querySelector('[name$="[unit]"]');
    if (unit.value === '' && suggestedUnit[e.target.value]) {
      unit.value = suggestedUnit[e.target.value];
    }
  }
});

// ---------- PART 3: LIVE TOTALS ----------

const money = new Intl.NumberFormat('en-KE', {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2
});

function updateTotals() {
  let grand = 0;
  container.querySelectorAll('.item').forEach(item => {
    const qty = parseFloat(item.querySelector('[name$="[quantity]"]').value) || 0;
    const price = parseFloat(item.querySelector('[name$="[price_per_unit]"]').value) || 0;
    const line = qty * price;
    grand += line;
    item.querySelector('.line-total').textContent = 'KES ' + money.format(line);
  });
  grandTotal.textContent = 'KES ' + money.format(grand);
}