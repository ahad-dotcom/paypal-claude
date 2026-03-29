// ============================================================
//  PayFlow — Main JavaScript
// ============================================================

// ── Navbar scroll effect ─────────────────────────────────────
const nav = document.querySelector('.nav');
if (nav) {
  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 50);
  });
}

// ── Mobile nav toggle ────────────────────────────────────────
const navToggle = document.querySelector('.nav-toggle');
if (navToggle) {
  navToggle.addEventListener('click', () => {
    document.body.classList.toggle('mobile-nav-open');
  });
}

// ── Sidebar toggle (dashboard) ───────────────────────────────
const sidebarToggle = document.querySelector('.sidebar-toggle');
const sidebar        = document.querySelector('.sidebar');
const sidebarOverlay = document.querySelector('.sidebar-overlay');

function openSidebar() {
  sidebar?.classList.add('open');
  sidebarOverlay?.classList.add('active');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  sidebar?.classList.remove('open');
  sidebarOverlay?.classList.remove('active');
  document.body.style.overflow = '';
}
sidebarToggle?.addEventListener('click', openSidebar);
sidebarOverlay?.addEventListener('click', closeSidebar);

// ── Toast notifications ──────────────────────────────────────
function showToast(message, type = 'info', duration = 4000) {
  const icons = { success: '✓', danger: '✕', warning: '⚠', info: 'ℹ' };
  const container = document.getElementById('toast-container') || (() => {
    const c = document.createElement('div');
    c.id = 'toast-container';
    document.body.appendChild(c);
    return c;
  })();

  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `
    <span class="toast-icon">${icons[type] || 'ℹ'}</span>
    <span>${message}</span>
    <button class="toast-close" onclick="this.parentElement.remove()">✕</button>
  `;
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('hide');
    setTimeout(() => toast.remove(), 350);
  }, duration);
}
window.showToast = showToast;

// ── Animated counters ────────────────────────────────────────
function animateCounter(el) {
  const target = parseFloat(el.dataset.target);
  const isFloat = el.dataset.target.includes('.');
  const suffix  = el.dataset.suffix || '';
  const prefix  = el.dataset.prefix || '';
  const duration = 2000;
  const start = performance.now();

  function update(now) {
    const elapsed = now - start;
    const progress = Math.min(elapsed / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    const current = target * eased;
    el.textContent = prefix + (isFloat ? current.toFixed(1) : Math.floor(current).toLocaleString()) + suffix;
    if (progress < 1) requestAnimationFrame(update);
  }
  requestAnimationFrame(update);
}

// ── Scroll animations & counter trigger ──────────────────────
const scrollObserver = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('visible');
      // counter
      const counter = entry.target.querySelector('[data-target]') || (entry.target.dataset.target ? entry.target : null);
      if (counter?.dataset.target) animateCounter(counter);
      scrollObserver.unobserve(entry.target);
    }
  });
}, { threshold: 0.15 });

document.querySelectorAll('.scroll-animate, [data-counter]').forEach(el => scrollObserver.observe(el));

// Trigger counters in view on load too
document.querySelectorAll('[data-target]').forEach(el => {
  const rect = el.getBoundingClientRect();
  if (rect.top < window.innerHeight) animateCounter(el);
  else {
    const obs = new IntersectionObserver(e => { if (e[0].isIntersecting) { animateCounter(el); obs.disconnect(); } }, { threshold: 0.5 });
    obs.observe(el);
  }
});

// ── Particle background ──────────────────────────────────────
function initParticles() {
  const container = document.querySelector('.hero-particles');
  if (!container) return;
  const count = 25;
  for (let i = 0; i < count; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    const size = Math.random() * 6 + 2;
    p.style.cssText = `
      width:${size}px; height:${size}px;
      left:${Math.random()*100}%;
      animation-duration:${Math.random()*15+10}s;
      animation-delay:${Math.random()*-20}s;
      opacity:${Math.random()*0.15+0.05};
    `;
    container.appendChild(p);
  }
}
initParticles();

// ── Password strength ────────────────────────────────────────
const pwdInput = document.getElementById('password');
const pwdBar   = document.querySelector('.password-strength-bar');
if (pwdInput && pwdBar) {
  pwdInput.addEventListener('input', () => {
    const val = pwdInput.value;
    let score = 0;
    if (val.length >= 8)  score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const widths = ['0%','30%','55%','80%','100%'];
    const colors = ['#ef4444','#f59e0b','#eab308','#84cc16','#10b981'];
    pwdBar.style.width  = widths[score];
    pwdBar.style.background = colors[score] || '#ef4444';
  });
}

// ── Password visibility toggle ───────────────────────────────
document.querySelectorAll('.pwd-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = btn.closest('.input-group').querySelector('input');
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? '👁' : '🙈';
  });
});

// ── OTP auto-advance ─────────────────────────────────────────
const otpInputs = document.querySelectorAll('.otp-input');
otpInputs.forEach((input, idx) => {
  input.addEventListener('input', e => {
    e.target.value = e.target.value.replace(/\D/g,'').slice(-1);
    if (e.target.value && idx < otpInputs.length - 1) otpInputs[idx+1].focus();
    updateOtpHidden();
  });
  input.addEventListener('keydown', e => {
    if (e.key === 'Backspace' && !e.target.value && idx > 0) otpInputs[idx-1].focus();
    if (e.key === 'ArrowLeft'  && idx > 0) otpInputs[idx-1].focus();
    if (e.key === 'ArrowRight' && idx < otpInputs.length-1) otpInputs[idx+1].focus();
  });
  input.addEventListener('paste', e => {
    e.preventDefault();
    const text = e.clipboardData.getData('text').replace(/\D/g,'');
    otpInputs.forEach((inp, i) => { inp.value = text[i] || ''; });
    updateOtpHidden();
    otpInputs[Math.min(text.length, otpInputs.length-1)].focus();
  });
});
function updateOtpHidden() {
  const hidden = document.getElementById('otp_code');
  if (hidden) hidden.value = [...otpInputs].map(i => i.value).join('');
}

// ── Confirm send money ───────────────────────────────────────
const sendForm = document.getElementById('send-money-form');
if (sendForm) {
  sendForm.addEventListener('submit', e => {
    const amount = parseFloat(document.getElementById('amount')?.value);
    const recipient = document.getElementById('recipient')?.value;
    if (!amount || amount <= 0) { e.preventDefault(); showToast('Enter a valid amount.', 'warning'); return; }
    if (!recipient) { e.preventDefault(); showToast('Enter a recipient.', 'warning'); return; }
  });
}

// ── Button loading state ─────────────────────────────────────
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', function() {
    const btn = this.querySelector('button[type="submit"]');
    if (btn && !btn.dataset.noloader) {
      const orig = btn.innerHTML;
      btn.innerHTML = '<span class="spinner"></span> Processing…';
      btn.disabled = true;
      // Re-enable if page doesn't redirect (validation failed etc.)
      setTimeout(() => { btn.innerHTML = orig; btn.disabled = false; }, 8000);
    }
  });
});

// ── Amount formatting ────────────────────────────────────────
const amountInputs = document.querySelectorAll('.amount-input');
amountInputs.forEach(input => {
  input.addEventListener('blur', () => {
    const val = parseFloat(input.value);
    if (!isNaN(val)) input.value = val.toFixed(2);
  });
  input.addEventListener('input', () => {
    // Remove any non-numeric except decimal
    input.value = input.value.replace(/[^0-9.]/g,'');
  });
});

// ── Chart.js dashboard charts ────────────────────────────────
function initCharts() {
  // Transaction chart
  const txnCtx = document.getElementById('txnChart');
  if (txnCtx && window.Chart) {
    const labels = JSON.parse(txnCtx.dataset.labels || '[]');
    const sent   = JSON.parse(txnCtx.dataset.sent   || '[]');
    const recv   = JSON.parse(txnCtx.dataset.recv   || '[]');
    new Chart(txnCtx, {
      type: 'line',
      data: {
        labels,
        datasets: [
          {
            label: 'Sent',
            data: sent,
            borderColor: '#ef4444',
            backgroundColor: 'rgba(239,68,68,.08)',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#ef4444',
            pointRadius: 4,
          },
          {
            label: 'Received',
            data: recv,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16,185,129,.08)',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#10b981',
            pointRadius: 4,
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { labels: { color: '#94a3b8', font: { family: 'Inter', size: 12 } } },
          tooltip: {
            backgroundColor: '#1a1930',
            borderColor: 'rgba(255,255,255,.08)',
            borderWidth: 1,
            titleColor: '#e2e8f0',
            bodyColor: '#94a3b8',
            callbacks: { label: ctx => ' $' + ctx.parsed.y.toFixed(2) }
          }
        },
        scales: {
          x: { grid: { color: 'rgba(255,255,255,.04)' }, ticks: { color: '#64748b', font: { family: 'Inter', size: 11 } } },
          y: { grid: { color: 'rgba(255,255,255,.04)' }, ticks: { color: '#64748b', font: { family: 'Inter', size: 11 }, callback: v => '$' + v } }
        }
      }
    });
  }
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initCharts);
else initCharts();

// ── Smooth scroll for anchor links ──────────────────────────
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth' }); }
  });
});
