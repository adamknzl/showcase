using ipk25chat_client;
using ipk25chat_client.Connectors;
using ipk25chat_client.Commands;
using ipk25chat_client.Messages;
using ipk25chat_client.States;

namespace ipk25chat_client.Syncers;

public class CommandSyncer
{
    private readonly Config _config;
    private readonly TcpConnector _connector;
    private readonly StateMachine _stateMachine;

    public CommandSyncer(Config config, TcpConnector connector, StateMachine stateMachine)
    {
        _config = config;
        _connector = connector;
        _stateMachine = stateMachine;
    }

    // Controls the synchronization of Tasks for input and output.
    public async Task RunAsync(CancellationToken cancellationToken = default)
    {
        while (!cancellationToken.IsCancellationRequested) // Run until a termination occurs.
        {
            var inputTask = Task.Run(() => Console.ReadLine(), cancellationToken);

            try
            {
                await Task.WhenAny(inputTask, Task.Delay(Timeout.Infinite, cancellationToken));

                if (cancellationToken.IsCancellationRequested)
                {
                    break;
                }

                string? currentCommand = inputTask.Result;

                if (string.IsNullOrWhiteSpace(currentCommand))
                {
                    // Graceful exit.
                    await SendByeAndExit();
                    break;
                }

                try
                {
                    if (_stateMachine.StateChanger(currentCommand, out string response))
                    {
                        if (!string.IsNullOrEmpty(response))
                        {
                            await _connector.SendAsync(response);
                        }
                    }
                    else
                    {
                        // Fallback to direct command processing.
                        var commandParser = new CommandParser(currentCommand, _config);
                        var messageBuilder = new MessageBuilder(commandParser, _config);
                        string? message = null;
                        try
                        {
                            message = messageBuilder.BuildFromCommand();
                        }
                        catch (Exception ex)
                        {
                            Console.WriteLine($"ERROR: {ex.Message}");
                        }

                        if (message != null)
                        {
                            await _connector.SendAsync(message);
                        }
                    }
                }
                catch (Exception ex)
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
                if (cancellationToken.IsCancellationRequested)
                    break;
            }
        }
        
        // Handles graceful termination.
        async Task SendByeAndExit()
        {
            try
            {
                var builder = new MessageBuilder(new CommandParser("BYE", _config), _config);
                var byeMessage = builder.BuildBye();
                await _connector.SendAsync(byeMessage);
            }
            catch (Exception ex)
            {
                Console.WriteLine($"ERROR: {ex.Message}");
            }
        }
    }
}