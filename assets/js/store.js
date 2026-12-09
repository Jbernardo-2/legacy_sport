$(function () {
  const key = 'legacy-cart';
  let cart = JSON.parse(localStorage.getItem(key) || '[]');
  cart = cart.map(item => {
    const supportsDorsal = item.categoria !== 'Fórmula 1';
    const supportsPatches = item.categoria === 'Fútbol';
    return {
      ...item,
      nombre_dorsal: supportsDorsal ? item.nombre_dorsal || '' : '',
      numero_dorsal: supportsDorsal ? item.numero_dorsal || '' : '',
      parches: supportsPatches ? Number(item.parches || 0) : 0,
      detalle_parches: supportsPatches ? item.detalle_parches || '' : ''
    };
  });
  let selectedShirtProducts = [];
  const formula1CompositeLayouts = {
    'Red Bull Racing': 'reversed',
    'Charles Leclerc': 'reversed',
    'Max Verstappen': 'reversed',
    'Mercedes-AMG': 'side-by-side',
    'Franco Colapinto': 'front-first',
    'Sergio Pérez': 'front-above'
  };
  const escapeHtml = text => $('<div>').text(text).html();

  const showCartToast = (title, productName) => {
    const toast = document.getElementById('cart-toast');
    if (!toast) return;
    document.getElementById('cart-toast-title').textContent = title;
    document.getElementById('cart-toast-product').textContent = productName;
    bootstrap.Toast.getOrCreateInstance(toast, { delay: 3500 }).show();
  };

  const save = () => {
    localStorage.setItem(key, JSON.stringify(cart));
    renderCart();
  };

  const shirtSizes = product => String(product.tallas_stock || '')
    .split('|')
    .filter(Boolean)
    .map(entry => {
      const [id, nombre, stock] = entry.split(':');
      return { id: Number(id), nombre, stock: Number(stock) };
    });

  const productTitle = product => {
    const name = String(product.nombre || '');
    const version = String(product.version || '');
    return version && !name.toLowerCase().includes(version.toLowerCase())
      ? `${name} · ${version}`
      : name;
  };

  const sameCartItem = (left, right) => left.id === right.id
    && String(left.talla_id || '') === String(right.talla_id || '')
    && (left.nombre_dorsal || '') === (right.nombre_dorsal || '')
    && (left.numero_dorsal || '') === (right.numero_dorsal || '')
    && Number(left.parches || 0) === Number(right.parches || 0)
    && (left.detalle_parches || '') === (right.detalle_parches || '');

  const renderCart = () => {
    const count = cart.reduce((sum, item) => sum + item.cantidad, 0);
    const total = cart.reduce((sum, item) => sum + item.precio * item.cantidad, 0);
    $('#cart-count').text(count);
    $('#cart-total').text('L ' + total.toFixed(2));
    $('#checkout-button').prop('disabled', !cart.length);

    if (!cart.length) {
      $('#cart-items').html('<p class="text-secondary">Tu carrito está vacío.</p>');
      return;
    }

    $('#cart-items').html(cart.map((item, index) => {
      const reservedElsewhere = cart.reduce((sum, other, otherIndex) => (
        otherIndex !== index && other.id === item.id && other.talla_id === item.talla_id
          ? sum + other.cantidad
          : sum
      ), 0);
      const maxQuantity = Math.max(1, Number(item.stock) - reservedElsewhere);
      return `
      <div class="d-flex justify-content-between gap-2 border-bottom py-2">
        <div><strong>${escapeHtml(productTitle(item))}</strong><br>
          <small>Talla ${escapeHtml(item.talla || 'No indicada')}</small>
          ${item.nombre_dorsal ? `<br><small>Dorsal ${escapeHtml(item.nombre_dorsal)} #${escapeHtml(item.numero_dorsal)}</small>` : ''}
          ${Number(item.parches) ? `<br><small>Con parches: ${escapeHtml(item.detalle_parches || 'Falta especificar; quítala y agrégala nuevamente')}</small>` : ''}
          <br>
          <small>L ${Number(item.precio).toFixed(2)} c/u</small>
        </div>
        <div class="d-flex align-items-center gap-2">
          <input class="form-control form-control-sm cart-quantity" data-index="${index}"
                 type="number" min="1" max="${maxQuantity}" value="${item.cantidad}" style="width:65px">
          <button class="btn btn-sm btn-link text-danger remove-item" data-index="${index}"
                  aria-label="Quitar ${escapeHtml(item.nombre)} del carrito">
            <i class="bi bi-trash"></i>
          </button>
        </div>
      </div>`;
    }).join(''));
  };

  const filterProducts = () => {
    const search = ($('#product-search').val() || '').toLowerCase();
    let visible = 0;
    let visibleShirts = 0;

    $('.category-card, .shirt-card').each(function () {
      const show = !search || ($(this).data('name') || '').includes(search);
      $(this).toggle(show);
      if (show) {
        visible++;
        if ($(this).hasClass('shirt-card')) visibleShirts++;
      }
    });

    $('#shirt-gallery').toggle(visibleShirts > 0);
    $('#empty-products').toggleClass('d-none', visible !== 0);
  };

  const updateShirtDetail = () => {
    const selectedId = $('#shirt-detail-version').val();
    const product = selectedShirtProducts.find(item => String(item.id) === selectedId);
    const addButton = document.getElementById('shirt-detail-add');
    const price = document.getElementById('shirt-detail-price');
    const stock = document.getElementById('shirt-detail-stock');
    const sizes = product ? shirtSizes(product) : [];
    const selectedSize = sizes.find(size => String(size.id) === $('#shirt-detail-size').val());
    const personalize = product?.categoria !== 'Fórmula 1'
      && $('#shirt-personalize-toggle').is(':checked');
    const dorsalName = $('#shirt-dorsal-name').val().trim();
    const dorsalNumber = $('#shirt-dorsal-number').val().trim();
    const dorsalIsValid = !personalize || (dorsalName !== '' && /^\d{1,3}$/.test(dorsalNumber));
    const patches = product?.categoria === 'Fútbol' && $('#shirt-patches').val() === '1';
    const patchDetails = $('#shirt-patch-details').val().trim();
    const patchDetailsAreValid = !patches || patchDetails !== '';

    if (!product) {
      price.textContent = '';
      stock.textContent = '';
      $(addButton).removeData('product');
      addButton.disabled = true;
      return;
    }

    $('#shirt-player-size-note').toggleClass('d-none', product.version !== 'Player');
    $('#shirt-detail-size').prop('disabled', sizes.length === 0);
    price.textContent = 'L ' + Number(product.precio).toLocaleString('es-HN', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
    const availableStock = selectedSize ? selectedSize.stock : Number(product.stock);
    stock.textContent = availableStock > 0
      ? `${availableStock} unidades disponibles en esta talla`
      : 'Agotada por el momento en esta talla';
    addButton.disabled = availableStock < 1 || !dorsalIsValid
      || !patchDetailsAreValid
      || (sizes.length > 0 && !selectedSize)
      || (product.diseno_id !== null && !selectedSize);
    addButton.setAttribute('aria-label', `Agregar ${product.nombre} al carrito`);
    $(addButton).data('product', {
      ...product,
      talla_id: selectedSize ? selectedSize.id : null,
      talla: selectedSize ? selectedSize.nombre : 'No aplica',
      stock: availableStock,
      nombre_dorsal: personalize ? dorsalName : '',
      numero_dorsal: personalize ? dorsalNumber : '',
      parches: patches ? 1 : 0,
      detalle_parches: patches ? patchDetails : ''
    });
  };

  const updateSizeOptions = product => {
    const sizes = shirtSizes(product);
    const sizeSelect = document.getElementById('shirt-detail-size');
    sizeSelect.replaceChildren(...sizes.map(size => {
      const option = new Option(
        size.stock > 0 ? `${size.nombre} · ${size.stock} disponibles` : `${size.nombre} · Agotada`,
        size.id
      );
      option.disabled = size.stock < 1;
      return option;
    }));
    if (sizes.length === 0) {
      const option = new Option('Sin tallas disponibles', '');
      option.disabled = true;
      sizeSelect.append(option);
    }
    const availableSize = sizes.find(size => size.stock > 0);
    if (availableSize) sizeSelect.value = String(availableSize.id);
  };

  const carousel = document.querySelector('.campaign-hero');
  if (carousel) {
    const slides = Array.from(carousel.querySelectorAll('.campaign-slide'));
    const indicators = Array.from(carousel.querySelectorAll('.campaign-indicator'));
    const pauseButton = carousel.querySelector('[data-carousel-toggle]');
    let activeSlide = 0;
    let isPaused = false;
    let autoplay;

    const showSlide = index => {
      activeSlide = (index + slides.length) % slides.length;
      slides.forEach((slide, slideIndex) => {
        const isActive = slideIndex === activeSlide;
        slide.classList.toggle('is-active', isActive);
        slide.setAttribute('aria-hidden', String(!isActive));
        slide.toggleAttribute('inert', !isActive);
      });
      indicators.forEach((indicator, slideIndex) => {
        const isActive = slideIndex === activeSlide;
        indicator.classList.toggle('is-active', isActive);
        if (isActive) indicator.setAttribute('aria-current', 'true');
        else indicator.removeAttribute('aria-current');
      });
    };

    const stopAutoplay = () => {
      window.clearInterval(autoplay);
      autoplay = undefined;
    };

    const startAutoplay = () => {
      stopAutoplay();
      if (document.hidden || isPaused) return;
      autoplay = window.setInterval(() => showSlide(activeSlide + 1), 5000);
    };

    indicators.forEach((indicator, index) => {
      indicator.addEventListener('click', () => {
        showSlide(index);
        startAutoplay();
      });
    });

    pauseButton.addEventListener('click', () => {
      isPaused = !isPaused;
      pauseButton.setAttribute('aria-pressed', String(isPaused));
      pauseButton.setAttribute('aria-label', isPaused ? 'Reanudar carrusel' : 'Pausar carrusel');
      pauseButton.innerHTML = `<i class="bi bi-${isPaused ? 'play' : 'pause'}-fill"></i>`;
      if (isPaused) stopAutoplay();
      else startAutoplay();
    });

    document.addEventListener('visibilitychange', () => {
      if (document.hidden) stopAutoplay();
      else startAutoplay();
    });
    startAutoplay();
  }

  $(document).on('click', '.shirt-select[data-products]', function () {
    const button = this;
    const modal = document.getElementById('shirt-detail-modal');
    selectedShirtProducts = JSON.parse(button.dataset.products || '[]');
    if (!modal || selectedShirtProducts.length === 0) {
      console.error('No se pudo abrir la camiseta: faltan sus datos de producto.');
      return;
    }

    const image = document.getElementById('shirt-detail-image');
    const sideLabel = document.getElementById('shirt-detail-side-label');
    const sideToggle = document.getElementById('shirt-detail-side-toggle');
    const photo = image.closest('.shirt-detail-photo');
    const select = document.getElementById('shirt-detail-version');
    const category = selectedShirtProducts[0].categoria;
    const isFormula1 = category === 'Fórmula 1';
    const shirtName = button.dataset.shirtName;
    document.getElementById('shirt-detail-title').textContent = button.dataset.shirtName;
    document.getElementById('shirt-detail-edition').textContent = button.dataset.shirtEdition;
    image.src = button.dataset.primaryUrl;
    image.alt = isFormula1
      ? `${shirtName} — vistas frontal y dorsal`
      : `${button.dataset.shirtName} — vista ${button.dataset.primarySide.toLowerCase()}`;
    sideLabel.textContent = button.dataset.primarySide;
    photo.classList.toggle('shirt-detail-photo--f1', isFormula1);
    if (isFormula1) {
      photo.dataset.f1Layout = formula1CompositeLayouts[shirtName] || 'standard';
    } else {
      delete photo.dataset.f1Layout;
    }
    modal.dataset.frontUrl = button.dataset.frontUrl || '';
    modal.dataset.backUrl = button.dataset.backUrl || '';
    const hasBothSides = Boolean(button.dataset.frontUrl && button.dataset.backUrl);
    sideToggle.classList.toggle('d-none', isFormula1 || !hasBothSides);
    sideToggle.dataset.side = button.dataset.primarySide.toLowerCase();
    sideToggle.innerHTML = `<i class="bi bi-arrow-left-right"></i> Ver ${button.dataset.primarySide === 'DORSO' ? 'frente' : 'dorso'}`;
    $('#shirt-personalize-option').toggleClass('d-none', category === 'Fórmula 1');
    $('#shirt-patch-options').toggleClass('d-none', category !== 'Fútbol');
    select.replaceChildren(...selectedShirtProducts.map(product => new Option(product.version, product.id)));
    $('#shirt-personalize-toggle').prop('checked', false);
    $('#shirt-dorsal-name,#shirt-dorsal-number').val('').prop('disabled', true);
    $('#shirt-personalization-fields').addClass('d-none');
    $('#shirt-patches').val('0');
    $('#shirt-patch-fields').addClass('d-none');
    $('#shirt-patch-details').val('').prop('disabled', true).prop('required', false);
    updateSizeOptions(selectedShirtProducts[0]);
    updateShirtDetail();
    bootstrap.Modal.getOrCreateInstance(modal).show();
  });

  $('#shirt-detail-version').on('change', function () {
    const product = selectedShirtProducts.find(item => String(item.id) === this.value);
    if (product) updateSizeOptions(product);
    updateShirtDetail();
  });
  $('#shirt-detail-size').on('change', updateShirtDetail);
  $('#shirt-personalize-toggle').on('change', function () {
    const enabled = this.checked;
    $('#shirt-personalization-fields').toggleClass('d-none', !enabled);
    $('#shirt-dorsal-name,#shirt-dorsal-number').prop('disabled', !enabled);
    if (!enabled) $('#shirt-dorsal-name,#shirt-dorsal-number').val('');
    updateShirtDetail();
  });
  $('#shirt-dorsal-name,#shirt-dorsal-number').on('input', updateShirtDetail);
  $('#shirt-patches').on('change', function () {
    const enabled = this.value === '1';
    $('#shirt-patch-fields').toggleClass('d-none', !enabled);
    $('#shirt-patch-details').prop('disabled', !enabled).prop('required', enabled);
    if (!enabled) $('#shirt-patch-details').val('');
    updateShirtDetail();
  });
  $('#shirt-patch-details').on('input', updateShirtDetail);

  $('#shirt-detail-side-toggle').on('click', function () {
    const modal = document.getElementById('shirt-detail-modal');
    const image = document.getElementById('shirt-detail-image');
    const sideLabel = document.getElementById('shirt-detail-side-label');
    const showingBack = this.dataset.side !== 'dorso';
    image.src = showingBack ? modal.dataset.backUrl : modal.dataset.frontUrl;
    sideLabel.textContent = showingBack ? 'DORSO' : 'FRENTE';
    image.alt = `${document.getElementById('shirt-detail-title').textContent} — vista ${showingBack ? 'dorsal' : 'frontal'}`;
    this.dataset.side = showingBack ? 'dorso' : 'frente';
    this.innerHTML = `<i class="bi bi-arrow-left-right"></i> Ver ${showingBack ? 'frente' : 'dorso'}`;
  });

  $(document).on('click', '.add-to-cart', function () {
    const product = $(this).data('product');
    const existing = cart.find(item => sameCartItem(item, product));
    const alreadyReserved = cart
      .filter(item => item.id === product.id && item.talla_id === product.talla_id)
      .reduce((sum, item) => sum + item.cantidad, 0);

    if (alreadyReserved >= product.stock) {
      showCartToast('Stock máximo alcanzado', product.nombre);
      return;
    }

    if (existing) {
      existing.cantidad += 1;
    } else {
      cart.push({ ...product, cantidad: 1 });
    }

    save();
    showCartToast('Agregado al carrito', product.nombre);
    const button = $(this);
    const originalHtml = button.html();
    const originalLabel = button.attr('aria-label');
    const productName = product.nombre;
    button.html('<i class="bi bi-check-lg"></i>');
    button.addClass('is-added').attr('aria-label', `${productName} agregado al carrito`);
    setTimeout(() => {
      button.html(originalHtml).removeClass('is-added').attr('aria-label', originalLabel);
    }, 800);
  });

  $(document).on('change', '.cart-quantity', function () {
    const index = Number($(this).data('index'));
    const item = cart[index];
    if (item) {
      const reservedElsewhere = cart.reduce((sum, other, otherIndex) => (
        otherIndex !== index && other.id === item.id && other.talla_id === item.talla_id
          ? sum + other.cantidad
          : sum
      ), 0);
      item.cantidad = Math.max(1, Math.min(Number($(this).val()), Number(item.stock) - reservedElsewhere));
    }
    save();
  });

  $(document).on('click', '.remove-item', function () {
    cart.splice(Number($(this).data('index')), 1);
    save();
  });

  $('#product-search').on('input', filterProducts);

  $('.clear-filters').on('click', function () {
    $('#product-search').val('');
    filterProducts();
  });

  $('.search-trigger').on('click', function () {
    const search = $('#header-search');
    const open = !search.hasClass('is-open');
    search.toggleClass('is-open', open);
    $(this).attr('aria-expanded', open);
    if (open) $('#product-search').trigger('focus');
  });

  $('.search-close').on('click', function () {
    $('#header-search').removeClass('is-open');
    $('.search-trigger').attr('aria-expanded', 'false').trigger('focus');
  });

  $('#checkout-form').on('submit', function (event) {
    event.preventDefault();
    const form = $(this);
    const data = form.serializeArray();
    data.push({ name: 'items', value: JSON.stringify(cart) });
    $('#checkout-message').html('<div class="alert alert-info">Guardando pedido...</div>');

    $.post('index.php?route=api/orders', $.param(data))
      .done(response => {
        if (!response.ok) {
          $('#checkout-message').html(`<div class="alert alert-danger">${escapeHtml(response.mensaje)}</div>`);
          return;
        }

        cart = [];
        save();
        $('#checkout-message').html(
          `<div class="alert alert-success">Pedido ${escapeHtml(response.pedido)} guardado. Abriendo WhatsApp...</div>`
        );
        window.open(response.whatsapp, '_blank');
        setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('checkout')).hide(), 1200);
      })
      .fail(xhr => {
        const message = xhr.responseJSON?.mensaje || 'No se pudo guardar el pedido.';
        $('#checkout-message').html(`<div class="alert alert-danger">${escapeHtml(message)}</div>`);
      });
  });

  renderCart();
});
