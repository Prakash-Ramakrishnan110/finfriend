(function () {
  if (document.getElementById('ffCalcModal')) return;

  const modalHtml = `
  <div class="ff-drawer-backdrop" id="ffCalcModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="ff-card" style="position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); width:min(92vw, 360px); z-index:60; box-shadow:0 20px 50px rgba(0,0,0,0.2);">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong style="font-size:16px;">Financial Calculator</strong>
        <button type="button" class="ff-btn ff-btn-outline" style="min-height:32px; padding:4px 10px;" onclick="document.getElementById('ffCalcModal').classList.remove('open')">Close</button>
      </div>
      <div style="display:flex; gap:6px; margin-bottom:12px;">
        <button type="button" id="ffTabStd" class="ff-btn ff-btn-primary" style="flex:1; min-height:36px;" onclick="ffSwitchCalc('std')">Calculator</button>
        <button type="button" id="ffTabLoan" class="ff-btn ff-btn-outline" style="flex:1; min-height:36px;" onclick="ffSwitchCalc('loan')">Loan &amp; Fine</button>
      </div>

      <div id="ffCalcStd">
        <input type="text" id="ffCalcDisplay" readonly value="0" style="width:100%; text-align:right; font-size:22px; font-weight:700; padding:10px 12px; border:1px solid #E5E7EB; border-radius:10px; background:#F5F6F8; margin-bottom:10px;">
        <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:8px;">
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcClear()">C</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcBack()">DEL</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('/')">/</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('*')">*</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('7')">7</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('8')">8</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('9')">9</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('-')">-</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('4')">4</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('5')">5</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('6')">6</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('+')">+</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('1')">1</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('2')">2</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('3')">3</button>
          <button type="button" class="ff-btn ff-btn-brand" style="grid-row:span 2;" onclick="ffCalcEval()">=</button>
          <button type="button" class="ff-btn ff-btn-outline" style="grid-column:span 2;" onclick="ffCalcAppend('0')">0</button>
          <button type="button" class="ff-btn ff-btn-outline" onclick="ffCalcAppend('.')">.</button>
        </div>
      </div>

      <div id="ffCalcLoan" style="display:none;">
        <label style="font-size:12px; font-weight:600; color:#6B7280;">Deposit / Pool Amount (₹)</label>
        <input type="number" id="ffPoolInput" value="45000" oninput="ffUpdateLoanCalc()" style="width:100%; padding:8px 10px; border:1px solid #E5E7EB; border-radius:8px; margin:4px 0 10px;">
        <label style="font-size:12px; font-weight:600; color:#6B7280;">Overdue Days (₹70/day)</label>
        <input type="number" id="ffLateInput" value="0" min="0" oninput="ffUpdateLoanCalc()" style="width:100%; padding:8px 10px; border:1px solid #E5E7EB; border-radius:8px; margin:4px 0 12px;">
        <div style="background:#F5F6F8; padding:12px; border-radius:10px; font-size:13px; display:grid; gap:6px;">
          <div style="display:flex; justify-content:space-between;"><span>Loan Slots (₹4,500 each):</span><strong id="ffOutSlots">10</strong></div>
          <div style="display:flex; justify-content:space-between;"><span>Total Repayment (₹5,000/loan):</span><strong id="ffOutRepay">₹50,000</strong></div>
          <div style="display:flex; justify-content:space-between;"><span>Installment + Fine:</span><strong id="ffOutFine" style="color:#FD1717;">₹2,500.00</strong></div>
        </div>
      </div>
    </div>
  </div>`;

  document.body.insertAdjacentHTML('beforeend', modalHtml);

  let expr = '0';
  const disp = () => document.getElementById('ffCalcDisplay');

  window.ffOpenCalc = function () {
    document.getElementById('ffCalcModal').classList.add('open');
  };
  window.ffSwitchCalc = function (tab) {
    document.getElementById('ffCalcStd').style.display = tab === 'std' ? 'block' : 'none';
    document.getElementById('ffCalcLoan').style.display = tab === 'loan' ? 'block' : 'none';
    document.getElementById('ffTabStd').className = 'ff-btn ' + (tab === 'std' ? 'ff-btn-primary' : 'ff-btn-outline');
    document.getElementById('ffTabLoan').className = 'ff-btn ' + (tab === 'loan' ? 'ff-btn-primary' : 'ff-btn-outline');
  };
  window.ffCalcClear = function () { expr = '0'; disp().value = expr; };
  window.ffCalcBack = function () { expr = expr.length > 1 ? expr.slice(0, -1) : '0'; disp().value = expr; };
  window.ffCalcAppend = function (ch) {
    expr = (expr === '0' && ch !== '.') ? ch : expr + ch;
    disp().value = expr;
  };
  window.ffCalcEval = function () {
    try {
      if (!/^[0-9+\-*/.() ]+$/.test(expr)) throw new Error('Invalid');
      const res = Function('"use strict";return (' + expr + ')')();
      expr = Number.isFinite(res) ? String(Math.round(res * 100) / 100) : 'Error';
    } catch {
      expr = 'Error';
    }
    disp().value = expr;
  };
  window.ffUpdateLoanCalc = function () {
    const pool = Math.max(0, Number(document.getElementById('ffPoolInput').value || 0));
    const days = Math.max(0, parseInt(document.getElementById('ffLateInput').value || '0', 10));
    const slots = Math.floor(pool / 4500);
    const repay = slots * 5000;
    const dueWithFine = 2500 + (days * 70);
    document.getElementById('ffOutSlots').textContent = slots + (pool % 4500 !== 0 ? ' (remainder ₹' + (pool % 4500) + ')' : '');
    document.getElementById('ffOutRepay').textContent = '₹' + repay.toLocaleString('en-IN');
    document.getElementById('ffOutFine').textContent = '₹' + dueWithFine.toLocaleString('en-IN', { minimumFractionDigits: 2 });
  };
})();
