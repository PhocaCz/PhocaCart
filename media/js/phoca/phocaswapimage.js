/*
 * Phoca SwapImage
 * https://www.phoca.cz
 *
 * Copyright (C) 2016 Jan Pavelka www.phoca.cz
 *
 * Licensed under the MIT license
 */

/* Return the image URL from the selected option or checked attribute option. */
function phSwapImageGetSelectedImage(attribute) {
	if (attribute.matches("select")) {
		var selectedOption = attribute.selectedOptions[0];
		return selectedOption ? selectedOption.getAttribute('data-image-option') : null;
	}

	var selectedInput = attribute.matches(":checked")
		? attribute
		: attribute.querySelector(":checked");

	return selectedInput ? selectedInput.getAttribute('data-image-option') : null;
}

/* Update the product image, webp source and gallery link together. */
function phSwapImageSetProductImage(imageElement, sourceElement, hrefElement, imageUrl, hrefUrl) {
	if (hrefElement && hrefUrl) {
		hrefElement.setAttribute("href", hrefUrl);
		hrefElement.setAttribute("data-href", hrefUrl);
	}

	if (imageElement && imageUrl) {
		imageElement.setAttribute("src", imageUrl);
		imageElement.setAttribute("data-image", imageUrl);
		imageElement.setAttribute("data-image-large", imageUrl);
	}

	if (sourceElement && imageUrl) {
		sourceElement.setAttribute("srcset", imageUrl);//webp
	}
}

/*
 * Replace the former j Query delegated change handler. Delegation keeps working
 * for product attributes added later by quick view or other dynamic content.
 */
function phSwapImageHandleAttributeChange(event) {
	var changedAttribute = event.target.closest(".phjProductAttribute");
	if (!changedAttribute) {
		return;
	}

	var phProductIdName = changedAttribute.getAttribute('data-product-id-name');
	if (!phProductIdName) {
		return;
	}

	var phProductImg = document.querySelector(".phjProductImage" + phProductIdName);
	var phProductSource = document.querySelector(".phjProductSource" + phProductIdName);// Webp source
	var phProductHref = document.querySelector(".phjProductHref" + phProductIdName + ".phImageGalleryHref");//phImageGalleryHref diff large and small e.g. in Photoswipe

	if (!phProductImg) {
		return;
	}

	var phDefaultSrc = phProductImg.getAttribute('data-image');// image includes data-image attribute
	var phDefaultHref = phProductHref ? phProductHref.getAttribute('data-href') : null;// image includes data-image attribute
	var phNewSrc = phSwapImageGetSelectedImage(changedAttribute);// Set image from current selectbox (selectbox which was changed)
	var phSelectedSrc = false; // Find selected image from all attributes of all select boxes in the form

	/* j Query(this).each(function( index ) {
		var phFoundSrc = j Query(this).find(':selected,:checked').data('image-option');
		if (phFoundSrc) {
			phSelectedSrc = phFoundSrc;
		}
	}); */

	var productForm = changedAttribute.closest("form");
	if (productForm) {
		productForm.querySelectorAll(".phjProductAttribute").forEach(function (attribute) {
			var phFoundSrc = phSwapImageGetSelectedImage(attribute);
			if (phFoundSrc) {
				phSelectedSrc = phFoundSrc;
			}
		});
	}

	var phNewHref = phNewSrc;
	var phSelectedHref = phSelectedSrc;

	if (phNewSrc) {
		// New image found - change to new image
		phSwapImageSetProductImage(phProductImg, phProductSource, phProductHref, phNewSrc, phNewHref);
	} else if (!phNewSrc && phSelectedSrc) {
		// New image not found but there is some selected image yet (e.g. selected previously in other select box)
		phSwapImageSetProductImage(phProductImg, phProductSource, phProductHref, phSelectedSrc, phSelectedHref);
	} else {
		// Return back to default image (no new image, no selected image by other select box)
		phSwapImageSetProductImage(phProductImg, phProductSource, phProductHref, phDefaultSrc, phDefaultHref);
	}
}

/* Register the delegated listener; this replaces the former j Query ready block. */
function phSwapImageInitialize() {
	document.addEventListener("change", phSwapImageHandleAttributeChange);
}

if (document.readyState === "loading") {
	document.addEventListener("DOMContentLoaded", phSwapImageInitialize, { once: true });
} else {
	phSwapImageInitialize();
}
