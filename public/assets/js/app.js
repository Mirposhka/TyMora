!function($) {
    "use strict";

    var MainApp = function () {
        this.$body = $("body");
        this.$btnFullScreen = $("#btn-fullscreen");
    };

    MainApp.prototype.initMetisMenu = function () {
        if ($("#side-menu").length && $.fn.metisMenu) {
            $("#side-menu").metisMenu();
        }
    };

    MainApp.prototype.initLeftMenuCollapse = function () {
        $('.button-menu-mobile').on('click', function (event) {
            event.preventDefault();
            $("body").toggleClass("enlarged");
        });
    };

    MainApp.prototype.initEnlarge = function () {
        if ($(window).width() < 1025) {
            $('body').addClass('enlarged');
        } else {
            $('body').removeClass('enlarged');
        }
    };

    MainApp.prototype.initActiveMenu = function () {
        $("#sidebar-menu a").each(function () {
            var pageUrl = window.location.href.split(/[?#]/)[0];
            if (this.href === pageUrl) {
                $(this).addClass("mm-active");
                $(this).parent().addClass("mm-active");
            }
        });
    };

    MainApp.prototype.initComponents = function () {
        $('[data-toggle="tooltip"]').tooltip();
        $('[data-toggle="popover"]').popover();
    };

    MainApp.prototype.initFullScreen = function () {
        this.$btnFullScreen.on("click", function (e) {
            e.preventDefault();
            if (!document.fullscreenElement) {
                if (document.documentElement.requestFullscreen) {
                    document.documentElement.requestFullscreen();
                }
            } else if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        });
    };

    MainApp.prototype.init = function () {
        this.initMetisMenu();
        this.initLeftMenuCollapse();
        this.initEnlarge();
        this.initActiveMenu();
        this.initComponents();
        this.initFullScreen();
    };

    $.MainApp = new MainApp();
    $.MainApp.Constructor = MainApp;
}(window.jQuery);

(function ($) {
    "use strict";
    $.MainApp.init();
})(window.jQuery);



