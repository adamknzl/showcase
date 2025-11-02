using System;
using System.Net;
using System.Net.Sockets;

namespace ipk25chat_client.Connectors;
public class UdpConnector
{
    private readonly UdpClient _udpClient;
    private readonly IPEndPoint _udpEndpoint;
    
    // Constructor of UdpConnector class. It sets the ipAddress and port values
    // to the ones specified by the user via CLI arguments.
    public UdpConnector(Config config)
    {
        IPAddress ipAddress = IPAddress.Parse(config.HostId ?? "127.0.0.1");
        int port = config.Port;
        
        _udpClient = new UdpClient();
        _udpEndpoint = new IPEndPoint(ipAddress, port);

        byte[] recBuffer = new byte[1024];
        byte[] message = System.Text.Encoding.UTF8.GetBytes("Hello from client");
        
        _udpClient.Send(message, message.Length, ipAddress.ToString(), port);

        Console.WriteLine("UDPConnector created.");
    }
}