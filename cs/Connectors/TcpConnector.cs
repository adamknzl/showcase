using System.Net;
using System.Net.Sockets;
using System.Text;

namespace ipk25chat_client.Connectors;

public class TcpConnector
{
    public TcpClient TcpClient { get; set; }
    public IPEndPoint TcpEndPoint { get; set; }

    private NetworkStream? _stream;

    public TcpConnector(Config config)
    {
        // Setting default values of host and port.
        var hostName = config.HostId ?? "127.0.0.1";
        var port = config.Port;
        
        IPAddress? ipAddress = null;
        
        // Parses hostname provided as URL into an IP address.
        if (!IPAddress.TryParse(hostName, out ipAddress))
            try
            {
                var hostEntry = Dns.GetHostEntry(hostName);
                
                ipAddress = hostEntry.AddressList
                    .FirstOrDefault(ip => ip.AddressFamily == AddressFamily.InterNetwork);

                if (ipAddress == null)
                {
                    ipAddress = IPAddress.Loopback;
                }
            }
            catch (Exception ex)
            {
                Console.WriteLine($"ERROR: {ex.Message}");
                ipAddress = IPAddress.Loopback;
            }

        TcpClient = new TcpClient();
        TcpEndPoint = new IPEndPoint(ipAddress, port);
    }

    public NetworkStream GetStream()
    {
        _stream ??= TcpClient.GetStream();
        return _stream;
    }

    // Asynchronous sending of message (collaborates with Task system in Syncers)
    public async Task SendAsync(string message)
    {
        var stream = GetStream();
        var messageBytes = Encoding.UTF8.GetBytes(message);
        await stream.WriteAsync(messageBytes, 0, messageBytes.Length);
    }

    // Method for closing a TCP connection.
    public void Close()
    {
        try
        {
            if (TcpClient.Connected)
                // First shutdown just the send side
                TcpClient.Client.Shutdown(SocketShutdown.Send);
        }
        catch (SocketException) {  }
        catch (ObjectDisposedException) {  }
        finally
        {
            TcpClient.Close();
        }
    }
}