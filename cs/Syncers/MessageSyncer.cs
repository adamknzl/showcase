using ipk25chat_client;
using ipk25chat_client.Connectors;
using ipk25chat_client.Commands;
using ipk25chat_client.Messages;
using System.Threading;
using ipk25chat_client.States;

namespace ipk25chat_client.Syncers;

public class MessageSyncer
{
    private readonly TcpConnector _connector;
    private readonly MessageParser _parser;
    private readonly StateMachine _stateMachine;

    public MessageSyncer(TcpConnector connector, MessageParser parser, StateMachine stateMachine)
    {
        _connector = connector;
        _parser = parser;
        _stateMachine = stateMachine;
    }

    // Controls the synchronization of Tasks for input and output.
    public async Task RunAsync(CancellationToken cancellationToken = default)
    {
        var stream = _connector.TcpClient.GetStream();
        var buffer = new byte[4096];

        while (!cancellationToken.IsCancellationRequested)
        {
            int bytesRead;

            try
            {
                bytesRead = await stream.ReadAsync(buffer, 0, buffer.Length, cancellationToken);

                if (bytesRead == 0)
                {
                    Console.WriteLine("Nothing received");
                    break;
                }

                var response = System.Text.Encoding.UTF8.GetString(buffer, 0, bytesRead);

                try
                {   
                    var messageType = MessageParser.GetMessageType(response);
                    string parsedResponse = _parser.Parse(response);
                    Console.WriteLine(parsedResponse);
                    
                    if (messageType == MessageType.Bye || messageType == MessageType.Err)
                    {
                        Console.WriteLine("Server sent termination signal. Closing client...");
                        _stateMachine.CancellationTokenSource.Cancel();
                        break;
                    }
                    
                    _stateMachine.ProcessIncomingMessage(response, messageType);
                }
                catch (FormatException ex)
                {
                    Console.WriteLine($"ERROR: {ex.Message}");
                }
            }
            catch (OperationCanceledException)
            {
                break;
            }
            catch (Exception ex)
            {
                Console.WriteLine($"ERROR: {ex.Message}");
                if (!cancellationToken.IsCancellationRequested)
                    await Task.Delay(1000, cancellationToken); // Brief pause before retrying.
                else
                    break;
            }
        }
    }
}