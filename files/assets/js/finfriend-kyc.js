(function () {
  // PIN Code -> City & State auto-fill via India Post API
  window.ffLookupPin = async function (pin, cityEl, stateEl, statusEl) {
    const clean = (pin || '').replace(/\D+/g, '');
    if (clean.length !== 6) return;
    if (statusEl) statusEl.textContent = 'Looking up PIN...';
    try {
      const res = await fetch('https://api.postalpincode.in/pincode/' + clean);
      const json = await res.json();
      if (Array.isArray(json) && json[0] && json[0].Status === 'Success' && json[0].PostOffice && json[0].PostOffice.length > 0) {
        const po = json[0].PostOffice[0];
        if (cityEl) cityEl.value = po.District || '';
        if (stateEl) stateEl.value = po.State || '';
        if (statusEl) statusEl.textContent = (po.District || '') + ', ' + (po.State || '');
      } else if (statusEl) {
        statusEl.textContent = 'PIN code not found';
      }
    } catch {
      if (statusEl) statusEl.textContent = '';
    }
  };

  // IFSC -> Bank Name & Branch auto-fill via Razorpay IFSC API
  window.ffLookupIfsc = async function (ifsc, bankEl, statusEl) {
    const clean = (ifsc || '').trim().toUpperCase();
    if (!/^[A-Z]{4}0[A-Z0-9]{6}$/.test(clean)) return;
    if (statusEl) statusEl.textContent = 'Looking up IFSC...';
    try {
      const res = await fetch('https://ifsc.razorpay.com/' + encodeURIComponent(clean));
      if (!res.ok) throw new Error('Not found');
      const json = await res.json();
      if (bankEl && json.BANK) bankEl.value = json.BANK;
      if (statusEl) statusEl.textContent = (json.BANK || '') + (json.BRANCH ? ' — ' + json.BRANCH : '');
    } catch {
      if (statusEl) statusEl.textContent = 'IFSC not found';
    }
  };

  // Client-side image compression before upload / hidden base64 submit
  window.ffCompressImage = function (fileInput, hiddenInput, previewImg, maxDim = 1200) {
    const file = fileInput.files && fileInput.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (ev) {
      const img = new Image();
      img.onload = function () {
        let w = img.width, h = img.height;
        if (w > maxDim || h > maxDim) {
          if (w > h) { h = Math.round((h * maxDim) / w); w = maxDim; }
          else { w = Math.round((w * maxDim) / h); h = maxDim; }
        }
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, w, h);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.78);
        if (hiddenInput) hiddenInput.value = dataUrl;
        if (previewImg) { previewImg.src = dataUrl; previewImg.style.display = 'block'; }
      };
      img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
  };
})();
