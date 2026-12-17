(function ($, _) {
  "use strict";

  function getTruncatedText($textWrapper) {
    let truncatedText = $textWrapper.attr("data-truncated-text");

    if (typeof truncatedText !== "string" || !truncatedText) {
      const $textElem = $textWrapper.find(".deensimc-contents");
      truncatedText = $textElem.length
        ? String($textElem.html() || "").trim()
        : "";

      if (truncatedText) {
        $textWrapper.attr("data-truncated-text", truncatedText);
      }
    }

    return truncatedText;
  }

  function setExpandedState($textWrapper, isExpanded) {
    const $textElem = $textWrapper.find(".deensimc-contents");
    const $btn = $textWrapper.find(".deensimc-toggle").first();
    const fullText = $textWrapper.attr("data-full-text");
    const truncatedText = getTruncatedText($textWrapper);

    if (!fullText || !truncatedText || !$btn.length || !$textElem.length) {
      return;
    }

    $textElem.html(isExpanded ? fullText : truncatedText);
    $textWrapper.attr("data-is-expanded", isExpanded ? "true" : "false");
    $btn.find(".fold-text").toggle(!isExpanded);
    $btn.find(".unfold-text").toggle(isExpanded);
    $btn.attr("aria-expanded", isExpanded ? "true" : "false");
  }

  function initTextLengthToggle($scope) {
    const $textWrappers = $scope
      .find(".contents-wrapper")
      .add($scope.filter(".contents-wrapper"));

    if (!$textWrappers.length) {
      return;
    }

    $textWrappers.each(function () {
      const $textWrapper = $(this);
      const $textElem = $textWrapper.find(".deensimc-contents");
      const $btn = $textWrapper.find(".deensimc-toggle").first();

      if (!$textElem.length || !$btn.length) {
        return;
      }

      const fullText = $textWrapper.attr("data-full-text");
      if (!fullText) {
        return;
      }

      // The server renders the truncated HTML by default; capture it once so
      // re-initialization (editor updates, track-fill clones) keeps it.
      const truncatedText = getTruncatedText($textWrapper);
      if (!truncatedText) {
        return;
      }

      if (typeof $textWrapper.attr("data-is-expanded") === "undefined") {
        $textWrapper.attr("data-is-expanded", "false");
      }

      setExpandedState(
        $textWrapper,
        $textWrapper.attr("data-is-expanded") === "true",
      );

      $btn
        .off("click.deensimcTextToggle")
        .on("click.deensimcTextToggle", function (e) {
          e.preventDefault();

          const $currentTextWrapper = $(this).closest(".contents-wrapper");
          const isExpanded =
            $currentTextWrapper.attr("data-is-expanded") === "true";

          setExpandedState($currentTextWrapper, !isExpanded);
        });
    });
  }

  window.initTextLengthToggle = initTextLengthToggle;
})(jQuery, window._);
