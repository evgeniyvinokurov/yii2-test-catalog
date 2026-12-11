import { PicsService } from './picsService.js';
import { CategoryService } from './categoryService.js';
import { ToolsService } from './toolsService.js';
import { AjaxService } from './ajaxService.js';

let ProductsService = {
	picSize:280,
	categories: [],
	products:[],
	productsAll:[],
	productsAllComplete:[],
	filters: [],
	getByApi: function(cb){
		let self = this;
		AjaxService.doAjax("/products-json", function(response){
			let products = [];
			let data = response && response.data ? response.data : [];

			for (var i = 0; i < data.length; i++) {
				let item = data[i];

				let product = {};

				// badge — по умолчанию пустая строка (как в getByApiAll)
				product.badge = "";

				// id
				product.id = item.id || 0;

				// картинка — генерируем через PicsService (как в getByApiAll)
				let res = PicsService.finallyGetPicUrl(self.picSize);
				product.url = res.final;
				product.urls = res.pre.reverse();

				// категория — строка названия (как в getByApiAll)
				product.category = (item.category && item.category.title) ? item.category.title : "Без категории";

				// название — title из API
				product.name = item.title || "Товар";

				// цена — строка с "$" и число priceval (как в getByApiAll)
				product.priceval = (item.price !== undefined && item.price !== null) ? parseFloat(item.price) : ToolsService.getRandomFloat(1, 2000, 2);
				product.price = "$" + product.priceval.toFixed(2);

				// вес — случайный (как в getByApiAll)
				product.weight = ToolsService.getRandomFloat(100, 500, 2);

				// дополнительные поля из API (если есть)
				product.slug = item.slug || "";
				product.stock = item.stock !== undefined ? item.stock : 0;
				product.is_active = item.is_active !== undefined ? item.is_active : true;
				product.description = item.description || "";

				products.push(product);
			}

			// self.products is the shopping cart — do NOT overwrite it with API results
			self.productsAll = self.productsAllComplete = products;

			if (cb) cb(products);
		});
	},
	getByApiAll: function(){
		let products = [];

		if (this.productsAll.length !== 0)
			return this.productsAll;

		for (var i = 0; i< 30; i++) {
			let product = { badge: "", id: i}

			let res = PicsService.finallyGetPicUrl(this.picSize);
			let category = CategoryService.getRandomCategory();

			product.url = res.final;
			product.urls = res.pre.reverse();
			product.category = category;
			product.name = CategoryService.getRandomAdjective() + " " + CategoryService.getRandomFoodName().trim() + " and " + CategoryService.getRandomFoodName().trim();

			product.name = product.name.toLowerCase();

			product.priceval = ToolsService.getRandomFloat(1, 2000, 2);
			product.price = "$" + product.priceval;

			product.weight = ToolsService.getRandomFloat(100, 500, 2);

			products.push(product);
		}

		this.productsAll = this.productsAllComplete = products;
		return this.productsAll;
	},
	filter: function(mask, from, to) {
		var self = this;

		if (mask) {
			this.filters.push("byTitle");
		} else {
			this.filters = this.filters.filter(f => f !== 'byTitle');
		}

		if (from && to) {
			this.filters.push("byPrice");
		} else {
			this.filters = this.filters.filter(f => f !== 'byPrice');
		}

		this.productsAll = this.productsAllComplete.filter(function(el) {
			var cond1 = mask ? (el.name.toLowerCase().indexOf(mask.toLowerCase()) != -1) : false;
			var price = parseFloat(el.price.replace("$", ""));
			var cond2 = from && to ? (((price) > parseFloat(from)) && (price < parseFloat(to))) : false;
			var result = true;

			for (var filter of self.filters) {
				switch (filter) {
				case "byTitle":
					result = result && cond1;
					break;
				case "byPrice":
					result = result && cond2;
					break;
				}
			}

			return result;
		});
		var countFiltered = self.productsAllComplete.length - this.productsAll.length;
		return countFiltered;
	},
	clearFilter: function(mask) {
		this.productsAll = this.productsAllComplete;
		return this.productsAll;
	},
	getTotalPrice: function() {
		let sum = 0;
		for(let i of this.products){
			sum += parseFloat(i.price.replace("$", ""));
		}
		return "$" + parseFloat(sum).toFixed(2);
	},
	getCurrentProducts: function(cb) {
		// Return cart contents only — never auto-fetch from API.
		// An empty cart must stay empty, not be filled with the whole catalog.
		if (cb) cb(this.products);
		return this.products;
	},
	getAllProducts: function(cb) {
		// Загружаем товары с сервера через JSON API
		this.getByApi(function(products){
			if (cb) cb(products);
		});
		// Возвращаем текущее состояние (может быть пустым, пока идёт запрос)
		return this.productsAll;
	},
	sortProducts: function(by, direction) {
		return this.productsAll = this.productsAll.sort(function(a, b) {

			if (by === "price" && direction === "asc") {
				return a["priceval"] - b["priceval"];
			}

			if (by === "price" && direction === "desc") {
				return b["priceval"] - a["priceval"];
			}

			if (by === "alph" && direction === "asc") {
				return a["name"].localeCompare(b["name"]);
			}

			if (by === "alph" && direction === "desc") {
				return b["name"].localeCompare(a["name"]);
			}

			return 0;
		});
	},
	filterProductsCategory: function(category){
		return this.productsAll  = this.productsAllComplete.filter(function(item){
			return item.category === category;
		})
	},
	getCategories: function(cb) {
		this.categories = [];
		let self = this;

		// Если товары уже загружены — берём категории из них сразу (без лишнего AJAX-запроса)
		if (this.productsAllComplete.length > 0) {
			for(let product of this.productsAllComplete){
				if (self.categories.indexOf(product.category) == -1) {
					self.categories.push(product.category);
				}
			}
			if (cb) cb(self.categories);
			return this.categories;
		}

		// Иначе загружаем товары и извлекаем категории из ответа
		this.getByApi(function(products){
			for(let product of products){
				if (self.categories.indexOf(product.category) == -1) {
					self.categories.push(product.category);
				}
			}
			if (cb) cb(self.categories);
		});
		return this.categories;
	},
	addProduct: function(item) {
		// Prevent duplicates — do not add the same product id twice
		var alreadyInCart = this.products.some(function(p) { return p.id === item.id; });
		if (!alreadyInCart) {
			this.products.push(item);
		}
		return this.products;
	},

};

export { ProductsService };
