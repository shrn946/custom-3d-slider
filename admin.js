jQuery(document).ready(function($) {
  let frame;
  const list = $('#slider-image-list');

  // Add images
  $('#add-slider-image').on('click', function(e) {
    e.preventDefault();
    if (frame) frame.open();
    frame = wp.media({
      title: 'Select or Upload Images',
      button: { text: 'Use These Images' },
      multiple: true
    });
    frame.on('select', function() {
      const attachments = frame.state().get('selection').toJSON();
      attachments.forEach(img => {
        list.append(`
          <li class="slider-image-item">
            <img src="${img.url}" alt="">
            <button class="remove-image button" type="button">×</button>
          </li>
        `);
      });
    });
    frame.open();
  });

  // Reorder support
  if ($.fn.sortable) {
    list.sortable({
      placeholder: "slider-item-placeholder"
    });
  }

  // Remove image
  list.on('click', '.remove-image', function() {
    $(this).closest('.slider-image-item').remove();
  });

  // Save form - populate hidden field with current image URLs
  $('#slider-save-form').on('submit', function() {
    const urls = [];
    $('#slider-image-list img').each(function() {
      urls.push($(this).attr('src'));
    });
    $('#slider_images_input').val(urls.join(','));
    // allow form to submit normally
  });

  // === NEW CODE: color picker & gradient toggle ===
  if ($('.color-field').length && typeof $.fn.wpColorPicker !== 'undefined') {
    $('.color-field').wpColorPicker();
  }

  $('#use_gradient').on('change', function() {
    if ($(this).is(':checked')) {
      $('#bg_color2_row').slideDown();
    } else {
      $('#bg_color2_row').slideUp();
    }
  });
});
