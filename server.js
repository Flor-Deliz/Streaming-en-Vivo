const express = require("express");
const http = require("http");
const socketIo = require("socket.io");

const app = express();
const server = http.createServer(app);
const io = socketIo(server);

app.get("/", (req, res) => {
    res.sendFile(__dirname + "/index.html");
});

// Mensajes de señalización para WebRTC
io.on("connection", (socket) => {
    console.log("Un nuevo usuario se ha conectado");

    socket.on("message", (message) => {
        console.log("Mensaje recibido: ", message);
        socket.broadcast.emit("message", message); // Enviar a todos los clientes excepto al emisor
    });

    socket.on("disconnect", () => {
        console.log("Un usuario se ha desconectado");
    });
});

server.listen(3000, () => {
    console.log("Servidor de señalización en el puerto 3000");
});
