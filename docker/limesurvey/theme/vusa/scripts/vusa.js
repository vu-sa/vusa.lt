// Vanilla pads the body for its fixed navbar; this header is in the flow.
(function () {
    function reset() { document.body.style.paddingTop = ''; }
    document.addEventListener('DOMContentLoaded', reset);
    document.addEventListener('pjax:complete', reset);
    window.addEventListener('load', reset);
})();
