(() => {
  'use strict';
  const form = document.querySelector('#bookingForm');
  const packageSelect = document.querySelector('#selectedPackage');
  if (!form || !packageSelect) return;

  let previousPackageId = null;
  let includedIds = new Set();

  // Called by the booking calculator for both native and jQuery change events.
  window.islaApplyPackageInclusions = function (changedField) {
    const packageId = packageSelect.selectedOptions[0]?.dataset.id || '';
    const packageChanged = packageId !== previousPackageId;
    const pkg = (window.islaPackages || []).find(item => String(item.id) === packageId);
    includedIds = new Set((pkg?.included_service_ids || []).map(String));
    previousPackageId = packageId;

    form.querySelectorAll('.price-check').forEach(box => {
      const included = includedIds.has(String(box.dataset.id || ''));
      if (packageChanged && box.dataset.packageAutoSelected === 'true' && !included) {
        box.checked = false;
        delete box.dataset.packageAutoSelected;
      }
      if (included && packageChanged && !box.checked) {
        box.checked = true;
        box.dataset.packageAutoSelected = 'true';
      }
      if (changedField === box && included && !box.checked) box.checked = true;
      box.dataset.packageIncluded = String(included);
      const price = box.closest('label')?.querySelector('span:last-child');
      if (price) {
        if (!price.dataset.catalogPriceText) price.dataset.catalogPriceText = price.textContent;
        price.textContent = included ? 'Included in package' : price.dataset.catalogPriceText;
        price.classList.toggle('package-included-price', included);
      }
    });

    form.querySelectorAll('.price-select').forEach(field => {
      if (changedField === field) delete field.dataset.packageAutoSelected;
      if (packageChanged && field.dataset.packageAutoSelected === 'true') {
        field.value = '';
        delete field.dataset.packageAutoSelected;
      }
      Array.from(field.options).forEach(option => {
        if (!option.value) return;
        if (!option.dataset.catalogPriceText) option.dataset.catalogPriceText = option.textContent;
        option.textContent = includedIds.has(String(option.dataset.id || ''))
          ? `${option.value} - Included in package` : option.dataset.catalogPriceText;
      });
      if (packageChanged) {
        const currentId = String(field.selectedOptions[0]?.dataset.id || '');
        const includedOption = Array.from(field.options).find(option => includedIds.has(String(option.dataset.id || '')));
        if (!includedIds.has(currentId) && includedOption) {
          field.value = includedOption.value;
          field.dataset.packageAutoSelected = 'true';
        }
      }
      field.dataset.packageIncluded = String(includedIds.has(String(field.selectedOptions[0]?.dataset.id || '')));
    });

    // A select can display only one item. List every included item, including
    // additional items in the same category and items retained after upgrades.
    let summary = document.getElementById('packageIncludedItems');
    if (!summary) {
      summary = document.createElement('p');
      summary.id = 'packageIncludedItems';
      summary.setAttribute('role', 'status');
      packageSelect.insertAdjacentElement('afterend', summary);
    }
    const names = (window.islaBookingCatalog || [])
      .filter(item => includedIds.has(String(item.id)))
      .map(item => item.name);
    summary.textContent = names.length ? `Included in your package: ${names.join(', ')}` : '';
  };
})();
