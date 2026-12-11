(function() {
	const phParams = Joomla.getOptions('phParamsPC') || {};
	const vendorId = Number(phParams['paddleVendorId']) || 0;

	if (vendorId <= 0) {
		console.error("Paddle vendor ID is missing or invalid.");
		return;
	}

	const paddle = window.Paddle;
	if (!paddle || typeof paddle.Setup !== "function") {
		console.error("Paddle SDK failed to load.");
		return;
	}

	if (Number(phParams['paddleSandbox']) === 1) {
		if (!paddle.Environment || typeof paddle.Environment.set !== "function") {
			console.error("Paddle sandbox environment API is unavailable.");
			return;
		}

		paddle.Environment.set('sandbox');
	}

	paddle.Setup({ vendor: vendorId });
})();
