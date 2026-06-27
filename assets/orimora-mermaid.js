/**
 * Orimora mermaid loader. Included via the `orimora-mermaid` snippet. Reads the
 * mermaid library URL from its own `data-mermaid-src` attribute and only loads it
 * when the page actually contains a diagram (`.mermaid`), so pages without one
 * pay nothing. Kept as a plugin asset (not inline) to stay CSP-friendly.
 */
(function () {
	var self = document.getElementById("orimora-mermaid");
	var src = self && self.getAttribute("data-mermaid-src");
	if (!src) {
		return;
	}

	function render() {
		if (!document.querySelector(".mermaid")) {
			return;
		}
		var lib = document.createElement("script");
		lib.src = src;
		lib.onload = function () {
			if (window.mermaid && typeof window.mermaid.run === "function") {
				window.mermaid.initialize({ startOnLoad: false });
				window.mermaid.run();
			}
		};
		document.head.appendChild(lib);
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", render);
	} else {
		render();
	}
})();
