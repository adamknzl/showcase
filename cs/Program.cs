using System.Net.Sockets;
using ipk25chat_client.Commands;
using ipk25chat_client.Connectors;
using ipk25chat_client.Messages;
using ipk25chat_client.States;
using ipk25chat_client.Syncers;

namespace ipk25chat_client;

internal static class Program
{
    public static async Task Main(string[] args)
    {
        // Initialization of utility classes.
        var parser = new ArgumentParser(args);
        var config = parser.Config;
        var messageParser = new MessageParser(config);
        var connector = new TcpConnector(config);

        // Connecting to TCP server.
        try
        {
            await connector.TcpClient.ConnectAsync(connector.TcpEndPoint);
        }
        catch (Exception ex)
        {
            Console.WriteLine($"ERROR: {ex.Message}");
            return;
        }

        // Handling synchronization of CLI input and sending/receiving server messages.
        var cts = new CancellationTokenSource(); // CancellationToken used for termination of program.

        Console.CancelKeyPress += async (sender, e) =>
        {
            e.Cancel = true;
            try
            {
                var builder = new MessageBuilder(config);
                var byeMessage = builder.BuildBye();
                await connector.SendAsync(byeMessage);
            }
            catch (Exception ex)
            {
                Console.WriteLine($"ERROR: {ex.Message}");
            }

            cts.Cancel();
        };

        var stateMachine = new StateMachine(config, cts);

        var commandSyncer = new CommandSyncer(config, connector, stateMachine);
        var messageSyncer = new MessageSyncer(connector, messageParser, stateMachine);

        var commandTask = Task.Run(() => commandSyncer.RunAsync(cts.Token));
        var messageTask = Task.Run(() => messageSyncer.RunAsync(cts.Token));

        try
        {
            await Task.WhenAny(commandTask, messageTask);

            if (commandTask.IsFaulted)
                Console.WriteLine($"Command task failed: {commandTask.Exception?.InnerException?.Message}");

            if (messageTask.IsFaulted)
                Console.WriteLine($"Message task failed: {messageTask.Exception?.InnerException?.Message}");
        }
        catch (Exception ex)
        {
            Console.WriteLine($"ERROR: {ex.Message}");
        }
        finally
        {
            cts.Cancel();

            try
            {
                await Task.Delay(500);

                if (connector.TcpClient.Connected)
                {
                    connector.TcpClient.Client.Shutdown(SocketShutdown.Send);

                    await Task.Delay(200);
                }
            }
            catch (Exception ex)
            {
                Console.WriteLine($"ERROR: {ex.Message}");
            }
            
            await Task.WhenAny(Task.WhenAll(commandTask, messageTask), Task.Delay(1000));
            
            connector.Close();
            cts.Dispose();
        }
    }
}