/*
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */

/* Escape literal search text for the local replace-all helper. */
function phAiEscapeRegExp(string) {
	return string.replace(/([.*+?^=!:${}()|\[\]\/\\])/g, "\\$1");
}

/* Replace literal text globally; this replaces the generic helper previously used by this script. */
function phAiReplaceAll(find, replace, string) {
	return string.replace(new RegExp(phAiEscapeRegExp(find), "g"), replace);
}

/* Show the loading overlay used while generating AI content. */
function phAiStartOverlay() {
	var overlay = document.getElementById("phOverlay");

	if (!overlay) {
		overlay = document.createElement("div");
		overlay.id = "phOverlay";
		overlay.innerHTML = '<div id="phLoaderFull"> </div>';
		document.body.appendChild(overlay);
	}

	overlay.style.display = "block";
}

/* Hide the loading overlay used while generating AI content. */
function phAiStopOverlay() {
	var overlay = document.getElementById("phOverlay");
	if (overlay) {
		overlay.style.display = "none";
	}
}

/* Show a localized AI message without inserting API or language text as HTML. */
function phAiShowMessage(messageElement, message, messageType) {
	if (!messageElement) {
		return;
	}

	var messageBox = document.createElement("div");
	messageBox.className = messageType === "success" ? "ph-msg-success-box" : "ph-msg-error-box";
	messageBox.textContent = message;
	messageElement.replaceChildren(messageBox);
}

function phAiCreateQuestion() {
	var phParams = Joomla.getOptions("phParamsPC");
	var fields = ["description", "description_long", "features", "metadesc"];
	var aiKeywords = document.getElementById("jform_aidata_ai_keywords");

	if (!aiKeywords) {
		return;
	}

	fields.forEach(function (field) {
		var keyQuestion = "ai_premade_question_" + field;
		//let keyQuestionSuffix = 'aiPremadeQuestionSuffix' + pHapitalizeFirstLetter(field);

		var question = "";
		//let questionSuffix = '';

		if (phParams[keyQuestion]) {
			question = phParams[keyQuestion];
		}

		/*if (phParams[keyQuestionSuffix]){
			questionSuffix = phParams[keyQuestionSuffix];
		}*/

		if (question && aiKeywords.value.trim() !== "") {
			question = question + ": " + aiKeywords.value.trim();
		}

		/*if (question && questionSuffix && questionSuffix.trim() !== '') {
			question = question + '. ' + questionSuffix + '.';
		} else */ if (question) {
			question = question + ".";
		}

		var questionInput = document.getElementById("ai_question_" + field);
		if (questionInput) {
			questionInput.value = question;
		}
	});

	/*let question = phParams['aiPremadeQuestionDescription'];
	let questionSuffix = phParams['aiPremadeQuestionSuffixDescription'];

	let aiKeywords = document.getElementById('jform_aidata_ai_keywords');

	if (aiKeywords.value.trim() !== '') {
		question = question + ': ' + aiKeywords.value.trim();
	}

	if (questionSuffix.trim() !== '') {
		question = question + '. ' + questionSuffix + '.';
	} else {
		question = question + '.';
	}

	document.getElementById('ai_question_description').value = question;*/
}

async function phAiGenerateAnswer(typeId) {
	var questionId = "ai_question_" + typeId;
	var targetId = "ai_content_" + typeId;
	var messageId = "ai_message_" + typeId;
	var apiUrl = "index.php?option=com_phocacart&task=item.ai";
	var questionInput = document.getElementById(questionId);
	var targetInput = document.getElementById(targetId);
	var messageElement = document.getElementById(messageId);

	if (!questionInput || !targetInput || !messageElement) {
		return false;
	}

	var prompt = questionInput.value;
	var bodyParams = new URLSearchParams();
	bodyParams.append("typeId", typeId);
	bodyParams.append("prompt", prompt);

	var csrfToken = Joomla.getOptions("csrf.token");
	if (csrfToken) {
		bodyParams.append(csrfToken, "1");
	}

	phAiStartOverlay();

	try {
		// Make request through administrator controller so the API key stays on the server
		var response = await fetch(apiUrl, {
			method: "POST",
			headers: {
				"Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
			},
			body: bodyParams.toString()
		});
		var responseData = await response.json();

		if (typeof responseData.error !== "undefined") {
			if (responseData.error.message) {
				phAiShowMessage(messageElement, responseData.error.message, "error");
			} else {
				console.log(responseData.error);
			}
			return false;
		}

		if (responseData.choices && responseData.choices.length > 0 && responseData.choices[0].message && responseData.choices[0].message.content) {
			targetInput.value = responseData.choices[0].message.content.trim();
		}
	} catch (error) {
		console.log(error);
		//document.getElementById(messageId).innerHTML = '<div class="ph-msg-error-box">' + error + '</div>';
		return false;
	} finally {
		phAiStopOverlay();
	}
}

function phAiPasteAnswer(typeId) {
	var phLang = Joomla.getOptions("phLangPC");
	var messageElement = document.getElementById("ai_message_" + typeId);
	var sourceInput = document.getElementById("ai_content_" + typeId);
	var targetId = "jform_" + typeId;

	if (!sourceInput || !messageElement) {
		return;
	}

	var sourceContent = phAiReplaceAll("\n", "<br>", sourceInput.value);

	// Is input field editor form field?
	var editorInstance = Joomla.editors && Joomla.editors.instances
		? Joomla.editors.instances[targetId]
		: null;
	var inputFieldEditor = editorInstance ? 1 : 0;
	var targetInput = document.getElementById(targetId);
	var currentContent = "";

	if (inputFieldEditor === 1) {
		currentContent = editorInstance.getValue();
	} else if (targetInput) {
		currentContent = targetInput.value;
	} else {
		return;
	}

	if (currentContent !== "" || currentContent === "<p></p>") {
		if (confirm(phLang.COM_PHOCACART_DESTINATION_FIELD_NOT_EMPTY_PRESS_OK_TO_OVERWRITE_CONTENTS_IN_DESTINATION_FIELD) === true) {
			if (inputFieldEditor === 1) {
				editorInstance.setValue(sourceContent);
			} else {
				targetInput.value = sourceContent;
			}
			phAiShowMessage(messageElement, phLang.COM_PHOCACART_SUCCESS_CONTENT_INSERTED, "success");
		}
	} else {
		if (inputFieldEditor === 1) {
			editorInstance.setValue(sourceContent);
		} else {
			targetInput.value = sourceContent;
		}
		phAiShowMessage(messageElement, phLang.COM_PHOCACART_SUCCESS_CONTENT_INSERTED, "success");
	}
}

/* Initialize the AI form controls; this replaces the former j Query-ready setup block. */
function phAiInitialize() {
	// Build the question from Ai Keywords parameter at start
	phAiCreateQuestion();

	// Change it when typing
	var aiKeywords = document.getElementById("jform_aidata_ai_keywords");
	if (aiKeywords) {
		aiKeywords.addEventListener("input", phAiCreateQuestion);
	}

	var aiQuestionBox = document.getElementById("phAiQuestionBox");
	if (!aiQuestionBox) {
		return;
	}

	// Add listeners to all buttons - generate action
	var generateButtons = aiQuestionBox.querySelectorAll(".phBtnGenerate");
	generateButtons.forEach(function (button) {
		button.addEventListener("click", function (event) {
			var generateButton = event.target.closest(".phBtnGenerate");
			if (generateButton) {
				phAiGenerateAnswer(generateButton.getAttribute('data-typeid'));
			}
		});
	});

	// Add listeners to all buttons - paste action
	var pasteButtons = aiQuestionBox.querySelectorAll(".phBtnPaste");
	pasteButtons.forEach(function (button) {
		button.addEventListener("click", function (event) {
			var pasteButton = event.target.closest(".phBtnPaste");
			if (pasteButton) {
				phAiPasteAnswer(pasteButton.getAttribute('data-typeid'));
			}
		});
	});
}

if (document.readyState === "loading") {
	document.addEventListener("DOMContentLoaded", phAiInitialize, { once: true });
} else {
	phAiInitialize();
}
