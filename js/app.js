// Small piece of JavaScript so you can see JS working on the page.

(function () {
    var hour = new Date().getHours();
    var greeting = hour < 12 ? 'Good morning' :
                   hour < 18 ? 'Good afternoon' : 'Good evening';

    var target = document.getElementById('greeting');
    if (target) {
        target.textContent = greeting + '! Ready to exchange some skills?';
    }
})();
