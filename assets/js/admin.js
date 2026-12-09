$(function () {
  const productModalElement = document.getElementById('product-modal');
  const modal = productModalElement ? new bootstrap.Modal(productModalElement) : null;
  const form = $('#product-form');
  const escapeHtml = text => $('<div>').text(text).html();
  const imagePreview = product => {
    const images = [
      ['Frente', product?.imagen_frente],
      ['Dorso', product?.imagen_reverso]
    ].filter(([, path]) => path);
    $('#product-image-preview').html(images.length
      ? images.map(([side, path]) => `
          <span class="d-inline-flex align-items-center gap-2 me-3">
            <img src="${escapeHtml(path)}" alt="" width="56" height="56" class="rounded object-fit-cover">
            <small>${side}</small>
          </span>`).join('')
      : '<small class="text-secondary">El diseño todavía no tiene imágenes guardadas.</small>');
  };
  const updateDesignOptions = () => {
    const categoryId = String($('[name="categoria"] option:selected').data('category-id') || '');
    $('#product-design option[data-category-id]').each(function () {
      $(this).prop('hidden', String(this.dataset.categoryId) !== categoryId);
    });
    const selected = $('#product-design option:selected');
    if (selected.val() && String(selected.data('category-id')) !== categoryId) {
      $('#product-design').val('');
      imagePreview(null);
    }
  };

  const updateSizeStockFields = () => {
    let total = 0;
    let hasSizes = false;
    $('.size-stock-toggle').each(function () {
      const selected = this.checked;
      const stockInput = $(this).closest('.size-stock-option').find('.size-stock-input');
      stockInput.prop('disabled', !selected);
      if (selected) {
        hasSizes = true;
        total += Math.max(0, Number(stockInput.val()) || 0);
      }
    });

    $('#product-stock-total')
      .prop('readonly', hasSizes)
      .val(hasSizes ? total : $('#product-stock-total').val());
    $('#product-stock-help').text(
      hasSizes
        ? 'Calculado automáticamente con el inventario de cada talla.'
        : 'Para productos sin tallas se controla una sola existencia total.'
    );
  };

  const updateAllowedSizes = () => {
    const version = $('[name="version"]').val();
    const playerSizes = ['S', 'M', 'L', 'XL', 'XXL'];
    const fanSizes = [...playerSizes, '3XL', '4XL'];
    const allowedSizes = version === 'Player'
      ? playerSizes
      : (version === 'Fan' || version === 'Retro' ? fanSizes : null);

    $('.size-stock-option').each(function () {
      const checkbox = $(this).find('.size-stock-toggle');
      const allowed = allowedSizes === null || allowedSizes.includes(this.dataset.sizeName);
      $(this).toggleClass('d-none', !allowed);
      if (!allowed) checkbox.prop('checked', false);
    });
    updateSizeStockFields();
  };

  $('#admin-product-search,#admin-stock-filter').on('input change', function () {
    const search = ($('#admin-product-search').val() || '').toLowerCase();
    const filter = $('#admin-stock-filter').val();
    $('#admin-products-table tbody tr').each(function () {
      const stock = Number($(this).data('stock'));
      const show = (!search || $(this).data('search').includes(search))
        && (!filter || (filter === 'available' && stock > 0)
          || (filter === 'low' && stock > 0 && stock < 5)
          || (filter === 'empty' && stock === 0));
      $(this).toggle(show);
    });
  });

  $('#new-product').on('click', () => {
    if (!modal || !form.length) return;
    form[0].reset();
    $('[name=id]').val('');
    $('#product-message').empty();
    updateDesignOptions();
    imagePreview(null);
    updateAllowedSizes();
    modal.show();
  });

  $(document).on('click', '.edit-product', function () {
    if (!modal || !form.length) return;
    const product = $(this).data('product');
    form[0].reset();
    $('#product-message').empty();
    Object.keys(product).forEach(key => {
      const field = $(`[name="${key}"]`);
      if (field.length && field.attr('type') !== 'file') field.val(product[key]);
    });

    updateDesignOptions();
    imagePreview(product);
    const selectedSizes = String(product.tallas || '').split(', ').filter(Boolean);
    $('.size-stock-toggle').each(function () {
      this.checked = selectedSizes.includes(this.value);
    });
    String(product.tallas_stock || '').split('|').filter(Boolean).forEach(entry => {
      const [sizeId, , stock] = entry.split(':');
      $(`[name="stock_por_talla[${sizeId}]"]`).val(stock);
    });
    updateAllowedSizes();
    modal.show();
  });

  $('.size-stock-toggle').on('change', updateSizeStockFields);
  $('[name="version"]').on('change', updateAllowedSizes);
  $('[name="categoria"]').on('change', updateDesignOptions);
  $('#product-design').on('change', function () {
    const product = $(this).find(':selected');
    imagePreview(product.val() ? {
      imagen_frente: product.data('front') || '',
      imagen_reverso: product.data('back') || ''
    } : null);
  });
  $(document).on('input', '.size-stock-input', updateSizeStockFields);

  form.on('submit', function (event) {
    event.preventDefault();
    $.ajax({
      url: 'index.php?route=api/admin/products/save',
      method: 'POST',
      data: new FormData(this),
      processData: false,
      contentType: false
    })
      .done(response => {
        if (response.ok) {
          location.reload();
          return;
        }
        $('#product-message').html(`<div class="alert alert-danger">${escapeHtml(response.mensaje)}</div>`);
      })
      .fail(xhr => {
        const message = xhr.responseJSON?.mensaje || 'No se pudo guardar el producto.';
        $('#product-message').html(`<div class="alert alert-danger">${escapeHtml(message)}</div>`);
      });

      updateDesignOptions();
  });

  $(document).on('click', '.delete-product', function () {
    if (!confirm('¿Eliminar este producto? Los pedidos anteriores conservarán su descripción.')) return;
    $.post('index.php?route=api/admin/products/delete', {
      id: $(this).data('id'),
      csrf: window.APP.csrf
    })
      .done(response => {
        if (response.ok) {
          location.reload();
          return;
        }
        alert(response.mensaje || 'No se pudo eliminar el producto.');
      })
      .fail(xhr => {
        const message = xhr.responseJSON?.mensaje || 'No se pudo eliminar el producto.';
        alert(message);
      });
  });

  const userModalElement = document.getElementById('user-modal');
  const userModal = userModalElement ? new bootstrap.Modal(userModalElement) : null;
  const userForm = $('#user-form');

  const openUserForm = user => {
    if (!userModal || !userForm.length) return;
    const editing = Boolean(user);
    if (!window.APP.isPrimaryAdmin) return;
    userForm[0].reset();
    userForm.find('[name="id"]').val(editing ? user.id : '');
    userForm.find('[name="nombre"]').val(editing ? user.nombre : '');
    userForm.find('[name="email"]').val(editing ? user.email : '');
    userForm.find('[name="estado"]').val(editing ? user.estado : 'Activo');
    userForm.find('[name="estado"] option[value="Inactivo"]')
      .prop('disabled', editing && Number(user.id) === Number(window.APP.userId));
    userForm.find('[name="password"]').val('').prop('required', !editing);
    $('#user-modal-title').text(editing ? 'Editar usuario' : 'Nuevo usuario');
    $('label[for="user-password"]').text(editing ? 'Nueva contraseña (opcional)' : 'Contraseña *');
    $('#user-password-help').text(
      editing
        ? 'Déjala vacía para conservar la contraseña actual.'
        : 'Usa al menos 8 caracteres.'
    );
    $('#user-message').empty();
    $('#save-user').prop('disabled', false).text('Guardar usuario');
    userModal.show();
  };

  $('#new-user').on('click', () => openUserForm(null));

  $(document).on('click', '.edit-user', function () {
    let user = $(this).data('user');
    if (typeof user === 'string') user = JSON.parse(user);
    openUserForm(user);
  });

  userForm.on('submit', function (event) {
    event.preventDefault();
    const button = $('#save-user');
    button.prop('disabled', true).text('Guardando...');
    $('#user-message').empty();
    $.post('index.php?route=api/admin/users/save', userForm.serialize())
      .done(response => {
        if (response.ok) {
          location.reload();
          return;
        }
        $('#user-message').html(
          `<div class="alert alert-danger">${escapeHtml(response.mensaje || 'No se pudo guardar el usuario.')}</div>`
        );
      })
      .fail(xhr => {
        const message = xhr.responseJSON?.mensaje || 'No se pudo guardar el usuario.';
        $('#user-message').html(`<div class="alert alert-danger">${escapeHtml(message)}</div>`);
      })
      .always(() => button.prop('disabled', false).text('Guardar usuario'));
  });

  $(document).on('click', '.delete-user', function () {
    const id = $(this).data('id');
    if (!window.APP.isPrimaryAdmin) {
      alert('Solo el administrador principal puede eliminar usuarios.');
      return;
    }
    if (Number(id) === Number(window.APP.userId)) {
      alert('No puedes eliminar tu propio usuario.');
      return;
    }
    if (!confirm('¿Eliminar este usuario? Ya no podrá iniciar sesión.')) return;
    $.post('index.php?route=api/admin/users/delete', { id, csrf: window.APP.csrf })
      .done(response => {
        if (response.ok) {
          location.reload();
          return;
        }
        alert(response.mensaje || 'No se pudo eliminar el usuario.');
      })
      .fail(xhr => {
        const message = xhr.responseJSON?.mensaje || 'No se pudo eliminar el usuario.';
        alert(message);
      });
  });

  const formatMoney = amount => 'L ' + Number(amount).toLocaleString('es-HN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });

  const orderModalElement = document.getElementById('order-edit-modal');
  if (orderModalElement) {
    const orderModal = new bootstrap.Modal(orderModalElement);
    const orderForm = $('#order-edit-form');
    const orderLines = $('#order-edit-lines');
    const orderPaymentModalElement = document.getElementById('order-payment-modal');
    const orderPaymentModal = orderPaymentModalElement
      ? new bootstrap.Modal(orderPaymentModalElement)
      : null;
    const orderPaymentForm = $('#order-payment-form');
    const productCatalog = JSON.parse($('#order-product-catalog').text() || '[]');
    const productCategories = [...new Set(productCatalog.map(product => product.categoria).filter(Boolean))]
      .sort((left, right) => left.localeCompare(right, 'es'));
    let editingOrder = null;
    let creatingOrder = false;

    const orderProductLabel = product => {
      const name = String(product.nombre || '');
      const version = String(product.version || '');
      return version && !name.toLowerCase().includes(version.toLowerCase())
        ? `${name} · ${version}`
        : name;
    };

    const sizesForProduct = product => String(product?.tallas_stock || '')
      .split('|')
      .filter(Boolean)
      .map(entry => {
        const [id, name, stock] = entry.split(':');
        return { id: Number(id), name, stock: Number(stock) || 0 };
      });

    const productForId = id => productCatalog.find(product => Number(product.id) === Number(id));

    const renderVersionOptions = category => {
      const versions = [...new Set(
        productCatalog
          .filter(product => product.categoria === category)
          .map(product => product.version)
          .filter(Boolean)
      )].sort((left, right) => left.localeCompare(right, 'es'));
      return [
        '<option value="">Selecciona una versión</option>',
        ...versions.map(version => `<option value="${escapeHtml(version)}">${escapeHtml(version)}</option>`)
      ].join('');
    };

    const renderProductOptions = (category, version, selectedProductId = 0) => {
      const needsVersion = creatingOrder && category === 'Fútbol';
      const options = [
        `<option value="">${creatingOrder && !category
          ? 'Selecciona primero una categoría'
          : (needsVersion && !version ? 'Selecciona primero una versión' : 'Selecciona un producto')}</option>`
      ];
      const products = creatingOrder
        ? productCatalog.filter(product => category
          && product.categoria === category
          && (!needsVersion || (version && product.version === version)))
        : productCatalog;
      products.forEach(product => {
        const selected = Number(product.id) === Number(selectedProductId);
        const inactive = product.estado !== 'Activo' && !selected;
        options.push(
          `<option value="${Number(product.id)}" ${selected ? 'selected' : ''} ${inactive ? 'disabled' : ''}>${escapeHtml(orderProductLabel(product))}${product.estado === 'Activo' ? '' : ' (Inactivo)'}</option>`
        );
      });
      return options.join('');
    };

    const updateOrderLineCustomization = row => {
      if (!creatingOrder) return;
      const product = productForId(row.find('.order-line-product').val());
      const dorsalAllowed = Boolean(product && product.categoria !== 'Fórmula 1');
      const patchesAllowed = Boolean(product && product.categoria === 'Fútbol');
      row.find('.order-line-dorsal-fields').toggleClass('d-none', !dorsalAllowed);
      row.find('.order-line-patches-fields').toggleClass('d-none', !patchesAllowed);
      if (!dorsalAllowed) {
        row.find('.order-line-shirt-name,.order-line-shirt-number').val('');
      }
      if (!patchesAllowed) {
        row.find('.order-line-patches').val('0').trigger('change');
      }
    };

    const availableSizeStock = (productId, sizeId, baseStock) => {
      const orderUnits = (editingOrder?.items || []).reduce((total, item) => {
        return Number(item.producto_id) === Number(productId) && Number(item.talla_id) === Number(sizeId)
          ? total + Number(item.cantidad || 0)
          : total;
      }, 0);
      return baseStock + orderUnits;
    };

    const renderSizeOptions = (product, item, selectedSize, quantity) => {
      const sizes = sizesForProduct(product);
      if (sizes.length === 0) {
        return '<option value="">No requiere talla</option>';
      }

      const legacyLabel = item.detalle_id && !item.talla_id
        ? 'Sin talla registrada (pedido antiguo)'
        : 'Selecciona talla';
      const options = [`<option value="">${legacyLabel}</option>`];
      sizes.forEach(size => {
        const available = availableSizeStock(product.id, size.id, size.stock);
        const status = available >= quantity ? `${available} disponibles` : `solo ${available} disponibles`;
        options.push(
          `<option value="${size.id}" ${Number(selectedSize) === size.id ? 'selected' : ''}>${escapeHtml(size.name)} · ${status}</option>`
        );
      });
      return options.join('');
    };

    const renderOrderLine = (item = {}) => {
      const detailId = item.detalle_id || '';
      const selectedProductId = Number(item.producto_id || 0);
      const product = productForId(selectedProductId);
      const selectedCategory = product?.categoria || '';
      const selectedVersion = product?.version || '';
      const categoryOptions = [
        '<option value="">Selecciona una categoría</option>',
        ...productCategories.map(category => `<option value="${escapeHtml(category)}">${escapeHtml(category)}</option>`)
      ];
      const versionOptions = renderVersionOptions(selectedCategory);
      const productOptions = renderProductOptions(selectedCategory, selectedVersion, selectedProductId);
      const quantity = Math.max(1, Number(item.cantidad || 1));
      const unitPrice = item.precio !== undefined
        ? Number(item.precio)
        : Number(product?.precio || 0);
      const hasSizes = sizesForProduct(product).length > 0;
      const row = $(`
        <div class="order-edit-line border rounded p-3" data-detail-id="${escapeHtml(detailId)}">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <strong class="order-line-title">${detailId ? 'Camiseta' : 'Nueva camiseta'}</strong>
            <button type="button" class="btn btn-sm btn-outline-danger remove-order-line" aria-label="Quitar camiseta">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>
          <div class="row g-2">
            <div class="col-lg-3 col-md-6 order-line-category-fields">
              <label class="form-label">Categoría *</label>
              <select class="form-select order-line-category">${categoryOptions.join('')}</select>
            </div>
            <div class="col-lg-2 col-md-6 order-line-version-fields">
              <label class="form-label">Versión *</label>
              <select class="form-select order-line-version">${versionOptions}</select>
            </div>
            <div class="col-lg-3 col-md-6">
              <label class="form-label">Producto *</label>
              <select class="form-select order-line-product">${productOptions}</select>
            </div>
            <div class="col-lg-2 col-md-6">
              <label class="form-label">Talla</label>
              <select class="form-select order-line-size">${renderSizeOptions(product, item, item.talla_id, quantity)}</select>
            </div>
            <div class="col-lg-2 col-md-4">
              <label class="form-label">Cantidad *</label>
              <input class="form-control order-line-quantity" type="number" min="1" step="1" value="${quantity}">
            </div>
            <div class="col-lg-2 col-md-4 order-line-dorsal-fields">
              <label class="form-label">Nombre dorsal</label>
              <input class="form-control order-line-shirt-name" maxlength="50" value="${escapeHtml(item.nombre_dorsal || '')}">
            </div>
            <div class="col-lg-2 col-md-4 order-line-dorsal-fields">
              <label class="form-label">Número dorsal</label>
              <input class="form-control order-line-shirt-number" maxlength="3" inputmode="numeric" value="${escapeHtml(item.numero_dorsal || '')}">
            </div>
            <div class="col-md-4 order-line-patches-fields">
              <label class="form-label">Parches</label>
              <select class="form-select order-line-patches">
                <option value="0" ${Number(item.parches || 0) ? '' : 'selected'}>Sin parches</option>
                <option value="1" ${Number(item.parches || 0) ? 'selected' : ''}>Con parches</option>
              </select>
            </div>
            <div class="col-md-5 order-line-patch-details-fields ${Number(item.parches || 0) ? '' : 'd-none'}">
              <label class="form-label">¿Cuáles parches?</label>
              <input class="form-control order-line-patch-details" maxlength="180"
                     value="${escapeHtml(item.detalle_parches || '')}"
                     ${Number(item.parches || 0) ? '' : 'disabled'}>
            </div>
            <div class="col-md-3 d-flex align-items-end">
              <small class="text-secondary order-line-price">Precio unitario: ${formatMoney(unitPrice)}</small>
            </div>
          </div>
        </div>
      `);
      row.find('.order-line-category')
        .val(selectedCategory)
        .prop('disabled', !creatingOrder);
      row.find('.order-line-category-fields').toggleClass('d-none', !creatingOrder);
      row.find('.order-line-version')
        .val(selectedVersion)
        .prop('disabled', !creatingOrder || selectedCategory !== 'Fútbol');
      row.find('.order-line-version-fields')
        .toggleClass('d-none', !creatingOrder || selectedCategory !== 'Fútbol');
      row.find('.order-line-product').prop(
        'disabled',
        creatingOrder && (!selectedCategory || (selectedCategory === 'Fútbol' && !selectedVersion))
      );
      if (!hasSizes) row.find('.order-line-size').prop('disabled', true);
      updateOrderLineCustomization(row);
      return row;
    };

    const updateOrderEstimate = () => {
      let total = (editingOrder?.items || [])
        .filter(item => item.producto_id === null || item.producto_id === undefined)
        .reduce((sum, item) => sum + Number(item.precio || 0) * Number(item.cantidad || 0), 0);

      orderLines.find('.order-edit-line').each(function () {
        const row = $(this);
        const detailId = Number(row.data('detail-id')) || null;
        const product = productForId(row.find('.order-line-product').val());
        const original = detailId
          ? (editingOrder?.items || []).find(item => Number(item.id) === detailId)
          : null;
        const price = original && Number(original.producto_id) === Number(product?.id)
          ? Number(original.precio)
          : Number(product?.precio || 0);
        const quantity = Math.max(0, Number(row.find('.order-line-quantity').val()) || 0);
        row.find('.order-line-price').text(`Precio unitario: ${formatMoney(price)}`);
        total += price * quantity;
      });
      $('#order-edit-total').text(formatMoney(total));
    };

    const openOrderEditor = (order, create = false) => {
      creatingOrder = create;
      editingOrder = create ? null : order;
      orderForm[0].reset();
      orderForm.find('[name="id"]').val(create ? '' : order.folio || '');
      orderForm.find('[name="nombre"]').val(order.nombre_cliente || '');
      orderForm.find('[name="telefono"]').val(order.telefono || '');
      orderForm.find('[name="direccion"]').val(order.direccion || '');
      orderForm.find('[name="ciudad"]').val(order.ciudad || '');
      orderForm.find('[name="observaciones"]').val(order.observaciones || '');
      orderForm.find('[name="estado"]').val(order.estado || 'Nuevo');
      $('#order-edit-title').text(create ? 'Registrar pedido' : 'Editar pedido');
      $('#order-edit-folio').text(order.folio || '');
      $('.order-status-field').toggleClass('d-none', create);
      $('#order-edit-help').text(create
        ? 'Se usará el precio vigente y se descontará el inventario al guardar. El pedido quedará como «Nuevo»; registra los pagos después con «Abonar».'
        : 'Los precios de líneas existentes se conservan; los productos nuevos usan el precio vigente. Los abonos se registran desde el botón «Abonar» del pedido.');
      $('#save-order-edit').text(create ? 'Registrar pedido' : 'Guardar cambios');
      $('#order-edit-message').empty();
      orderLines.empty();

      const editableItems = (order.items || []).filter(item => item.producto_id !== null && item.producto_id !== undefined);
      editableItems.forEach(item => {
        orderLines.append(renderOrderLine({
          ...item,
          detalle_id: item.id,
          producto_id: item.producto_id,
          talla_id: item.talla_id
        }));
      });

      const lockedItems = (order.items || []).filter(item => item.producto_id === null || item.producto_id === undefined);
      const lockedMessage = lockedItems.length
        ? `Se conservarán ${lockedItems.length} línea(s) histórica(s) cuyos productos ya fueron eliminados; no se pueden editar.`
        : '';
      $('#order-locked-lines').text(lockedMessage).toggleClass('d-none', !lockedMessage);
      if (create) orderLines.append(renderOrderLine());
      updateOrderEstimate();
      orderModal.show();
    };

    $('#new-order').on('click', () => openOrderEditor({ items: [] }, true));

    $(document).on('click', '.edit-order', function () {
      let order = $(this).data('order');
      if (typeof order === 'string') order = JSON.parse(order);
      openOrderEditor(order);
    });

    $(document).on('click', '.register-order-payment', function () {
      if (!orderPaymentModal || !orderPaymentForm.length) return;

      let order = $(this).data('order');
      if (typeof order === 'string') order = JSON.parse(order);
      const total = Number(order.total) || 0;
      const paid = Number(order.anticipo_recibido) || 0;
      const balance = Math.max(
        0,
        Math.round(Number(order.saldo_pendiente ?? total - paid) * 100) / 100
      );

      orderPaymentForm[0].reset();
      orderPaymentForm.find('[name="id"]').val(order.folio || '');
      $('#order-payment-folio').text(order.folio || '');
      $('#order-payment-customer').text(order.nombre_cliente || '');
      $('#order-payment-total').text(formatMoney(total));
      $('#order-payment-paid').text(formatMoney(paid));
      $('#order-payment-balance').text(formatMoney(balance));
      $('#order-payment-amount').attr('max', balance.toFixed(2)).prop('disabled', balance <= 0);
      $('#order-payment-method').prop('disabled', balance <= 0);
      $('#order-payment-message').html(
        balance <= 0
          ? '<div class="alert alert-info mb-0">Este pedido ya está pagado por completo.</div>'
          : ''
      );
      $('#save-order-payment').prop('disabled', balance <= 0);

      const history = (order.abonos || []).map(payment => `
        <div class="d-flex justify-content-between align-items-center border rounded px-3 py-2">
          <span><strong>${formatMoney(payment.monto)}</strong> · ${escapeHtml(payment.metodo_pago || '')}</span>
          <small class="text-secondary">${escapeHtml(payment.created_at || '')}</small>
        </div>
      `).join('');
      $('#order-payment-history').html(
        history || '<p class="text-secondary mb-0">Aún no hay abonos registrados.</p>'
      );
      orderPaymentModal.show();
    });

    orderPaymentForm.on('submit', function (event) {
      event.preventDefault();
      const amount = Number($('#order-payment-amount').val());
      const balance = Number($('#order-payment-amount').attr('max'));
      const method = $('#order-payment-method').val();
      if (!Number.isFinite(amount) || amount <= 0 || amount > balance || !method) {
        $('#order-payment-message').html(
          '<div class="alert alert-danger">Verifica el monto y el método de pago. El abono no puede superar el saldo pendiente.</div>'
        );
        return;
      }

      const button = $('#save-order-payment');
      button.prop('disabled', true).text('Guardando...');
      $('#order-payment-message').empty();
      $.post('index.php?route=api/admin/orders/add-payment', orderPaymentForm.serialize())
        .done(response => {
          if (!response.ok) {
            $('#order-payment-message').html(
              `<div class="alert alert-danger">${escapeHtml(response.mensaje || 'No se pudo registrar el abono.')}</div>`
            );
            return;
          }
          location.reload();
        })
        .fail(xhr => {
          const message = xhr.responseJSON?.mensaje || 'No se pudo registrar el abono.';
          $('#order-payment-message').html(`<div class="alert alert-danger">${escapeHtml(message)}</div>`);
        })
        .always(() => button.prop('disabled', false).text('Guardar abono'));
    });

    $(document).on('click', '.mark-order-delivered', function () {
      const button = $(this);
      const folio = button.data('id');
      if (!confirm(`¿Confirmar que el pedido ${folio} fue entregado?`)) return;

      const originalMarkup = button.html();
      button.prop('disabled', true).text('Actualizando...');
      $.post('index.php?route=api/admin/orders/mark-delivered', {
        id: folio,
        csrf: window.APP.csrf
      })
        .done(response => {
          if (!response.ok) {
            alert(response.mensaje || 'No se pudo marcar el pedido como entregado.');
            return;
          }
          alert(response.mensaje || 'Pedido marcado como entregado.');
          location.reload();
        })
        .fail(xhr => {
          alert(xhr.responseJSON?.mensaje || 'No se pudo marcar el pedido como entregado.');
        })
        .always(() => button.prop('disabled', false).html(originalMarkup));
    });

    $('#add-order-line').on('click', () => {
      orderLines.append(renderOrderLine());
      updateOrderEstimate();
    });

    $(document).on('click', '.remove-order-line', function () {
      $(this).closest('.order-edit-line').remove();
      updateOrderEstimate();
    });

    $(document).on('change', '.order-line-product', function () {
      const row = $(this).closest('.order-edit-line');
      const product = productForId(this.value);
      const hasSizes = sizesForProduct(product).length > 0;
      row.find('.order-line-size')
        .html(renderSizeOptions(product, {}, '', Number(row.find('.order-line-quantity').val()) || 1))
        .prop('disabled', !hasSizes);
      updateOrderLineCustomization(row);
      updateOrderEstimate();
    });

    $(document).on('change', '.order-line-category', function () {
      const row = $(this).closest('.order-edit-line');
      const category = this.value;
      const needsVersion = category === 'Fútbol';
      row.find('.order-line-version')
        .html(renderVersionOptions(category))
        .val('')
        .prop('disabled', !needsVersion);
      row.find('.order-line-version-fields').toggleClass('d-none', !needsVersion);
      row.find('.order-line-product')
        .html(renderProductOptions(category, ''))
        .val('')
        .prop('disabled', !category || needsVersion);
      row.find('.order-line-size')
        .html('<option value="">Selecciona primero un producto</option>')
        .prop('disabled', true);
      updateOrderLineCustomization(row);
      updateOrderEstimate();
    });

    $(document).on('change', '.order-line-version', function () {
      const row = $(this).closest('.order-edit-line');
      const category = row.find('.order-line-category').val();
      row.find('.order-line-product')
        .html(renderProductOptions(category, this.value))
        .val('')
        .prop('disabled', !this.value);
      row.find('.order-line-size')
        .html('<option value="">Selecciona primero un producto</option>')
        .prop('disabled', true);
      updateOrderLineCustomization(row);
      updateOrderEstimate();
    });

    $(document).on('change', '.order-line-patches', function () {
      const row = $(this).closest('.order-edit-line');
      const enabled = this.value === '1';
      const details = row.find('.order-line-patch-details');
      row.find('.order-line-patch-details-fields').toggleClass('d-none', !enabled);
      details.prop('disabled', !enabled);
      if (!enabled) details.val('');
    });

    $(document).on('input change', '.order-line-quantity,.order-line-size,.order-line-shirt-name,.order-line-shirt-number,.order-line-patches,.order-line-patch-details', updateOrderEstimate);

    orderForm.on('submit', function (event) {
      event.preventDefault();
      const items = [];
      let invalidQuantity = false;
      let invalidProduct = false;
      let invalidDorsal = false;
      let invalidPatches = false;
      orderLines.find('.order-edit-line').each(function () {
        const row = $(this);
        const quantity = Number(row.find('.order-line-quantity').val());
        const product = productForId(row.find('.order-line-product').val());
        const shirtName = row.find('.order-line-shirt-name').val().trim();
        const shirtNumber = row.find('.order-line-shirt-number').val().trim();
        const patches = row.find('.order-line-patches').val() === '1';
        const patchDetails = row.find('.order-line-patch-details').val().trim();
        if (!product) invalidProduct = true;
        if (!Number.isInteger(quantity) || quantity < 1) invalidQuantity = true;
        if ((shirtName === '') !== (shirtNumber === '')
          || shirtName.length > 50
          || (shirtNumber !== '' && !/^\d{1,3}$/.test(shirtNumber))
          || (creatingOrder && product?.categoria === 'Fórmula 1' && (shirtName || shirtNumber))) {
          invalidDorsal = true;
        }
        if (patches && !patchDetails) invalidPatches = true;
        items.push({
          detalle_id: row.data('detail-id') || '',
          producto_id: row.find('.order-line-product').val() || '',
          talla_id: row.find('.order-line-size').val() || '',
          cantidad: quantity,
          nombre_dorsal: row.find('.order-line-shirt-name').val(),
          numero_dorsal: row.find('.order-line-shirt-number').val(),
          parches: patches,
          detalle_parches: patches ? patchDetails : ''
        });
      });
      if (invalidQuantity) {
        $('#order-edit-message').html('<div class="alert alert-danger">Cada cantidad debe ser un número entero mayor que cero.</div>');
        return;
      }
      if (invalidProduct) {
        $('#order-edit-message').html('<div class="alert alert-danger">Selecciona un producto activo para cada línea del pedido.</div>');
        return;
      }
      if (invalidDorsal) {
        $('#order-edit-message').html('<div class="alert alert-danger">Completa juntos el nombre y número del dorsal; Fórmula 1 no admite personalización.</div>');
        return;
      }
      if (invalidPatches) {
        $('#order-edit-message').html('<div class="alert alert-danger">Especifica cuáles parches se solicitan en cada camiseta que lleva parches.</div>');
        return;
      }

      const button = $('#save-order-edit');
      button.prop('disabled', true).text('Guardando...');
      $('#order-edit-message').empty();
      const formData = orderForm.serializeArray();
      formData.push({ name: 'items', value: JSON.stringify(items) });
      const endpoint = creatingOrder
        ? 'index.php?route=api/admin/orders/create'
        : 'index.php?route=api/admin/orders/update';
      $.post(endpoint, $.param(formData))
        .done(response => {
          if (!response.ok) {
            $('#order-edit-message').html(`<div class="alert alert-danger">${escapeHtml(response.mensaje || 'No se pudo actualizar el pedido.')}</div>`);
            return;
          }
          alert(response.mensaje || 'Pedido actualizado.');
          location.reload();
        })
        .fail(xhr => {
          const message = xhr.responseJSON?.mensaje || 'No se pudo actualizar el pedido.';
          $('#order-edit-message').html(`<div class="alert alert-danger">${escapeHtml(message)}</div>`);
        })
        .always(() => button.prop('disabled', false).text('Guardar cambios'));
    });

    $(document).on('click', '.delete-order', function () {
      const folio = $(this).data('id');
      if (!confirm(`¿Eliminar el pedido ${folio}? El inventario solo se restaurará cuando se pueda identificar la talla.`)) return;
      $.post('index.php?route=api/admin/orders/delete', { id: folio, csrf: window.APP.csrf })
        .done(response => {
          if (!response.ok) {
            alert(response.mensaje || 'No se pudo eliminar el pedido.');
            return;
          }
          alert(response.mensaje || 'Pedido eliminado.');
          location.reload();
        })
        .fail(xhr => {
          alert(xhr.responseJSON?.mensaje || 'No se pudo eliminar el pedido.');
        });
    });
  }

});
