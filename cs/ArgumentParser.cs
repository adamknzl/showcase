using System;

namespace ipk25chat_client
{
    public class ArgumentParser
    {
        private string? _portType;
        private string? _hostId;
        private int _port = 4567;
        private int _udpTimeout = 250;
        private int _udpRetransmissions = 3;

        public Config Config { get; private set; }

        public ArgumentParser(string[] args)
        {
            ParseArguments(args);
            Config = new Config
            {
                PortType = _portType,
                HostId = _hostId,
                Port = _port,
                UdpTimeout = _udpTimeout,
                UdpRetransmissions = _udpRetransmissions,
            };
        }

        private void ParseArguments(string[] args)
        {
            for (int i = 0; i < args.Length; i++)
            {
                switch (args[i])
                {
                    case "-h":
                        string helpMessage = @"
ipk25chat-client | client for a chat server using the IPK25-CHAT protocol

Usage:
./ipk25chat-client [OPTIONS]

Options:
    -t      Transport protocol used for connection (user-provided, mandatory)
    -s      Server IP or hostname (user-provided, mandatory)
    -p      Server port (4567 by default)
    -d      UDP confirmation timeout (in milliseconds) (250 by default)
    -r      Maximum number of UDP retransmissions (3 by default)
    -h      Prints this program help output and exits
                        ";
                        Console.WriteLine(helpMessage);
                        Environment.Exit(0);
                        break;
                    
                    case "-t":
                        _portType = args[i + 1];
                        break;
                    
                    case "-s":
                        _hostId = args[i + 1];
                        break;
                    
                    case "-p":
                        _port = Convert.ToInt16(args[i + 1]);
                        break;
                    
                    case "-d":
                        _udpTimeout = Convert.ToInt16(args[i + 1]);
                        break;
                    
                    case "-r":
                        _udpRetransmissions = Convert.ToInt16(args[i + 1]);
                        break;
                }
            }
        }
    }
}