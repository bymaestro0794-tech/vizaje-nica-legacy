<div class="product-color-sheet__header">
	<button
		type="button"
		class="product-color-sheet__back"
		data-color-select-close
		aria-label="<?= $lclang === 'ro' ? 'Înapoi' : 'Назад' ?>"
	>
		<img src="/app/img/icons-2/arrow-left.svg" alt="">
	</button>
	<strong class="product-color-sheet__title">
		<?= $lclang === 'ro' ? 'alegeți nuanța' : 'выберите оттенок' ?>
	</strong>
</div>
<label class="product-color-sheet__search">
	<input
		type="search"
		data-color-select-search
		placeholder="<?= $lclang === 'ro' ? 'denumirea nuanței' : 'название оттенка' ?>"
		aria-label="<?= $lclang === 'ro' ? 'Căutați nuanța' : 'Поиск оттенка' ?>"
		autocomplete="off"
	>
	<img src="/app/img/icons/search.svg" alt="">
</label>
