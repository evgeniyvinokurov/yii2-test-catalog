let AjaxService = {
	doAjax: function(url, cb, method = "GET", data = null) {
		fetch(url, {
			method: method,
			headers: {
				"Content-Type": "application/json",
				"Accept": "application/json"
			},
			body: data ? JSON.stringify(data) : null
		})
		.then(response => response.json())
		.then(json => {
			if (cb) cb(json);
		})
		.catch(error => {
			console.error("Ajax error:", error);
			if (cb) cb(null);
		});
	}
};

export { AjaxService };
