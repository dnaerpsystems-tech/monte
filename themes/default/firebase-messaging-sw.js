self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    event.waitUntil(self.clients.openWindow(event.notification.data.FCM_MSG.data.url));
});
importScripts('https://www.gstatic.com/firebasejs/4.9.1/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/4.9.1/firebase-messaging.js');
/*Update this config*/
var firebaseConfig = {
    apiKey: "AIzaSyDtffbEiT33AeqET6yhA4tVSuLgCzPWu3Q",
    authDomain: "fa-push-notifications.firebaseapp.com",
    databaseURL: "https://fa-push-notifications.firebaseio.com",
    projectId: "fa-push-notifications",
    storageBucket: "fa-push-notifications.appspot.com",
    messagingSenderId: "819938641971",
    appId: "1:819938641971:web:68f8f577540ebb35a7bb46",
    measurementId: "G-WZ3LHYQ9VZ"
};
firebase.initializeApp(firebaseConfig);

const messaging = firebase.messaging();
messaging.setBackgroundMessageHandler(function (payload) {
    const notificationTitle = payload.notification.title;
    const notificationOptions = {
        body: payload.notification.body,
        icon: payload.notification.icon
    };
    return self.registration.showNotification(notificationTitle,
        notificationOptions);
});


// [END background_handler]
