document.addEventListener('DOMContentLoaded', () => {
  // Account dropdown menu
  document.querySelectorAll('[data-dropdown-toggle]').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      e.stopPropagation();
      const target = btn.closest('.dropdown')?.querySelector('.dropdown-content');
      if (target) {
        target.classList.toggle('hidden');
      }
    });
  });

  document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-content').forEach(el => el.classList.add('hidden'));
  });

  // Project jump select
  const jumpSelect = document.getElementById('project_quick_jump_box');
  if (jumpSelect) {
    jumpSelect.addEventListener('change', () => {
      if (jumpSelect.value) {
        window.location.href = jumpSelect.value;
      }
    });
  }

  // Toggle collapsible fieldsets
  document.querySelectorAll('fieldset.collapsible > legend').forEach(legend => {
    legend.style.cursor = 'pointer';
    legend.addEventListener('click', () => {
      const fs = legend.parentElement;
      fs.classList.toggle('collapsed');
      const body = fs.querySelector('div');
      if (body) {
        body.style.display = fs.classList.contains('collapsed') ? 'none' : '';
      }
    });
  });

  // Toggle inline issue update form
  document.querySelectorAll('[data-toggle-target]').forEach(el => {
    el.addEventListener('click', e => {
      e.preventDefault();
      const target = document.getElementById(el.getAttribute('data-toggle-target'));
      if (target) {
        target.style.display = target.style.display === 'none' ? 'block' : 'none';
        target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    });
  });

  // Confirm buttons/forms
  document.querySelectorAll('[data-confirm]').forEach(el => {
    const evt = el.tagName === 'FORM' ? 'submit' : 'click';
    el.addEventListener(evt, e => {
      if (!confirm(el.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  // Project identifier auto-generation from name
  const projName = document.getElementById('project_name');
  const projIdent = document.getElementById('project_identifier');
  if (projName && projIdent && !projIdent.dataset.locked) {
    let userEdited = projIdent.value.trim() !== '';
    projIdent.addEventListener('input', () => { userEdited = true; });
    projName.addEventListener('input', () => {
      if (!userEdited) {
        projIdent.value = projName.value
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-+|-+$/g, '')
          .slice(0, 60);
      }
    });
  }
});
