(() => {
  'use strict';
  const form = document.querySelector('#bookingForm');
  const select = document.querySelector('#selectedPackage');
  if (!form || !select) return;

  const normalize = (value) => String(value || '').toLowerCase().replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, ' ').trim().replace(/\s+/g, ' ');
  const inclusionTerms = () => {
    const selected = select.selectedOptions[0];
    const pkg = (window.islaPackages || []).find((item) => String(item.id) === String(selected?.dataset.id));
    let source = pkg?.inclusions ?? pkg?.freebies ?? '';
    if (typeof source === 'string') {
      try { source = JSON.parse(source); } catch (_) { source = source.split(/[\r\n,|]+/); }
    }
    return (Array.isArray(source) ? source : [source]).map(normalize).filter(Boolean);
  };
  const categoryAliases = {
    gowns: ['gown', 'bridal dress', 'bridal attire'],
    suits: ['suit', 'tuxedo', 'groom attire'],
    food: ['food', 'catering', 'meal'],
    honeymoon_experience: ['honeymoon'],
    romantic_extras: ['romantic extra', 'fireworks', 'sky lantern', 'violin'],
    photography: ['photography', 'photograph', 'photo', 'videography', 'videographer']
  };
  const containsTerm = (text, term) => text === term || text.includes(term) || term.includes(text);
  const serviceIncluded = (service, terms) => {
    const name = normalize(service?.name);
    const category = normalize(service?.category);
    if (!name) return false;
    if (terms.some((term) => containsTerm(name, term))) return true;
    const groups = category === 'services' ? ['photography'] : [category];
    return groups.some((group) => (categoryAliases[group] || []).some((alias) => terms.some((term) => {
      const normalizedAlias = normalize(alias);
      return term.includes(normalizedAlias) && name.includes(normalizedAlias);
    })));
  };

  function applyPackage() {
    const terms = inclusionTerms();
    const catalog = window.islaBookingCatalog || [];
    const servicesById = new Map(catalog.map((service) => [String(service.id), service]));
    const includedIds = new Set(catalog.filter((service) => serviceIncluded(service, terms)).map((service) => String(service.id)));
    window.islaPackageIncludedServiceIds = includedIds;

    form.querySelectorAll('.price-check').forEach((box) => {
      const service = servicesById.get(String(box.dataset.id || ''));
      const included = Boolean(service && includedIds.has(String(service.id)));
      box.dataset.packageIncluded = included ? 'true' : 'false';
      const label = box.closest('label');
      if (included) box.checked = true;
      if (label) {
        const price = label.querySelector('span:last-child');
        if (price) {
          if (!price.dataset.catalogPriceText) price.dataset.catalogPriceText = price.textContent.trim();
          price.textContent = included ? 'Included in package' : price.dataset.catalogPriceText;
          price.classList.toggle('package-included-price', included);
        }
      }
      box.dispatchEvent(new Event('change', { bubbles: true }));
    });

    form.querySelectorAll('.price-select').forEach((field) => {
      const option = field.selectedOptions[0];
      const service = option ? servicesById.get(String(option.dataset.id || '')) : null;
      field.dataset.packageIncluded = service && includedIds.has(String(service.id)) ? 'true' : 'false';
      field.dispatchEvent(new Event('change', { bubbles: true }));
    });

    const selectIncludedItem = (field, category) => {
      const candidates = catalog.filter((service) => normalize(service.category) === category && includedIds.has(String(service.id)));
      if (!candidates.length) return;
      const current = field.selectedOptions[0];
      if (current && includedIds.has(String(current.dataset.id || ''))) return;
      const candidateIds = new Set(candidates.map((service) => String(service.id)));
      const matchingOption = [...field.options].find((option) => candidateIds.has(String(option.dataset.id || '')));
      if (matchingOption) {
        field.value = matchingOption.value;
        field.dataset.packageIncluded = 'true';
        field.dispatchEvent(new Event('change', { bubbles: true }));
      }
    };
    selectIncludedItem(form.querySelector('[data-category="gowns"]'), 'gowns');
    selectIncludedItem(form.querySelector('[data-category="suits"]'), 'suits');
  }

  select.addEventListener('change', () => setTimeout(applyPackage, 0));
  document.addEventListener('isla:packageSelected', () => setTimeout(applyPackage, 0));
  form.addEventListener('change', (event) => {
    if (event.target.matches('.price-check') && event.target.dataset.packageIncluded === 'true' && !event.target.checked) {
      event.target.checked = true;
      event.target.dispatchEvent(new Event('change', { bubbles: true }));
      return;
    }
    if (event.target.matches('.price-select')) {
      const service = (window.islaBookingCatalog || []).find((item) => String(item.id) === String(event.target.selectedOptions[0]?.dataset.id || ''));
      event.target.dataset.packageIncluded = service && (window.islaPackageIncludedServiceIds || new Set()).has(String(service.id)) ? 'true' : 'false';
    }
  });
  setTimeout(applyPackage, 0);
})();
