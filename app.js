// Live fee / "they receive" preview on the dashboard send form.
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('send-form');
  if (!form) { return; }

  var select = form.querySelector('[name=recipient_id]');
  var amount = form.querySelector('[name=amount]');
  var feeOut = document.getElementById('fee-out');
  var totalOut = document.getElementById('total-out');
  var recvOut = document.getElementById('recv-out');
  var feePct = parseFloat(form.getAttribute('data-fee-pct'));
  var minFee = parseInt(form.getAttribute('data-min-fee'), 10);

  function usd(cents) { return '$' + (cents / 100).toFixed(2); }

  function update() {
    var value = parseFloat((amount.value || '').replace(/[$,]/g, ''));
    if (!(value > 0)) {
      feeOut.textContent = '$0.00';
      totalOut.textContent = '$0.00';
      recvOut.textContent = '-';
      return;
    }
    var cents = Math.round(value * 100);
    var fee = Math.max(minFee, Math.round(cents * feePct / 100));
    var opt = select.options[select.selectedIndex];
    var rate = parseFloat(opt.getAttribute('data-rate'));
    var cur = opt.getAttribute('data-currency');
    feeOut.textContent = usd(fee);
    totalOut.textContent = usd(cents + fee);
    recvOut.textContent = (value * rate).toLocaleString(undefined, { maximumFractionDigits: 2 }) + ' ' + cur;
  }

  amount.addEventListener('input', update);
  select.addEventListener('change', update);
  update();
});
