/* Blog page settings (Wbcom Designs > Essential > Blog page): per-layout cards and the section rows. */
jQuery(function($) {
	var layoutDefaults = ( window.wbcomBlogIndexSettings || {} ).layoutDefaults || {};
	var $radios = $('input[name="wbcom_essential_blog_index_layout"]');
	var $list   = $('#wbcom-sections-list');

	function layout() {
		return $radios.filter(':checked').val() || '';
	}

	// Show only the cards that belong to the picked layout.
	function toggleUI() {
		var val = layout();
		$('[data-wbe-layouts]').each(function() {
			this.hidden = this.getAttribute('data-wbe-layouts').split(' ').indexOf(val) === -1;
		});
		if ((val === 'magazine' || val === 'newspaper') && !$list.children('.wbcom-section-row').length) {
			(layoutDefaults[val] || []).forEach(addSection);
		}
	}

	function addSection(data) {
		data = data || {};
		var $row = $($('#tmpl-wbcom-section-row').html().replace(/\{\{INDEX\}\}/g, $list.children().length));
		if (data.title) $row.find('.wbcom-section-row__title').val(data.title);
		if (data.category) $row.find('select[name*="[category]"]').val(data.category);
		if (data.display_type) $row.find('select[name*="[display_type]"]').val(data.display_type);
		if (data.posts_count) $row.find('input[name*="[posts_count]"]').val(data.posts_count);
		$list.append($row);
		renumber();
	}

	function renumber() {
		$list.children('.wbcom-section-row').each(function(i) {
			$(this).attr('data-index', i).find('.wbcom-section-row__number').text(i + 1);
			$(this).find('[name]').each(function() {
				this.name = this.name.replace(/\[(\d+|\{\{INDEX\}\})\]/, '[' + i + ']');
			});
		});
	}

	$radios.on('change', toggleUI);
	toggleUI();

	$('#wbcom-add-section').on('click', function() {
		addSection();
	});

	$list.on('click', '.wbcom-section-row__remove', function() {
		$(this).closest('.wbcom-section-row').remove();
		renumber();
	});

	$list.sortable({
		handle: '.wbcom-section-row__handle',
		placeholder: 'wbcom-section-row--placeholder',
		update: renumber
	});
});
