using ipk25chat_client.Commands;
using ipk25chat_client.Connectors;
using ipk25chat_client.Messages;

namespace ipk25chat_client.States;

// Implementaton of a Mealy machine which controls the program flow.
public class StateMachine
{
    private StateType _currentState;
    private readonly Config _config;
    public CancellationTokenSource CancellationTokenSource { get; } // Used for graceful termination.
    private readonly StateContext _stateContext;

    public StateMachine(Config config, CancellationTokenSource cts)
    {
        _config = config;
        CancellationTokenSource = cts;
        _stateContext = new StateContext(StateType.Start);
    }

    // Uses StateContext to change states of FSM, disables user from entering forbidden states.
    public bool StateChanger(string message, out string response)
    {
        response = string.Empty;
        
        CommandParser? commandParser = null;
        MessageBuilder? messageBuilder = null;

        if (_stateContext.InputMessage == MessageType.None && !string.IsNullOrWhiteSpace(message))
        {
            commandParser = new CommandParser(message, _config);
    
            // Check state before attempting to build a message.
            if (_stateContext.CurrentState != StateType.Open && 
                (commandParser.CommandType == CommandType.Msg || commandParser.CommandType == CommandType.Join))
            {
                Console.WriteLine($"ERROR: Cannot send {commandParser.CommandType} in {_stateContext.CurrentState} state");
                return false;
            }
    
            messageBuilder = new MessageBuilder(commandParser, _config);
        }

        switch (_stateContext.CurrentState)
        {
            case StateType.Start:
                
                if (_stateContext.InputMessage == MessageType.None && commandParser != null)
                {
                    if (commandParser.CommandType == CommandType.Auth)
                    {
                        response = messageBuilder!.BuildAuth();
                        _stateContext.CurrentState = StateType.Auth;
                        
                        return true;
                    }
                    else
                    {
                        response = messageBuilder!.BuildBye();
                        _stateContext.CurrentState = StateType.End;
                        
                        return true;
                    }
                }

                if (_stateContext.InputMessage == MessageType.Err || _stateContext.InputMessage == MessageType.Bye)
                {
                    _stateContext.CurrentState = StateType.End;
                    
                    return true;
                }
                
                break;
            
            case StateType.Auth:
                
                if (_stateContext.InputMessage == MessageType.None && commandParser != null)
                {
                    response = messageBuilder!.BuildBye();
                    _stateContext.CurrentState = StateType.End;
                    
                    return true;
                }

                if (_stateContext.InputMessage == MessageType.Err || _stateContext.InputMessage == MessageType.Bye)
                {
                    _stateContext.CurrentState = StateType.End;
                    
                    return true;
                }

                if (_stateContext.InputMessage == MessageType.Msg)
                {
                    response = messageBuilder!.BuildErr(response);
                    _stateContext.CurrentState = StateType.End;
                    
                    return true;
                }

                if (_stateContext.InputMessage == MessageType.ReplyNeg)
                {
                    response = messageBuilder!.BuildAuth();
                    
                    return true;
                }
                
                if (_stateContext.InputMessage == MessageType.ReplyPos)
                {
                    _stateContext.CurrentState = StateType.Open;
                    
                    return true;
                }
                
                break;
            
            case StateType.Open:
                
                if (_stateContext.InputMessage == MessageType.None && commandParser != null)
                {
                    if (commandParser.CommandType == CommandType.Join)
                    {
                        response = messageBuilder!.BuildJoin();
                        _stateContext.CurrentState = StateType.Join;
                        
                        return true;
                    }
                    
                    if(commandParser.CommandType != CommandType.Join && commandParser.CommandType != CommandType.Auth)
                    {
                        response = messageBuilder!.BuildMsg();
                        
                        return true;
                    }
                }

                if (_stateContext.InputMessage == MessageType.Err || _stateContext.InputMessage == MessageType.Bye)
                {
                    _stateContext.CurrentState = StateType.End;
                    
                    return true;
                }

                if (_stateContext.InputMessage == MessageType.ReplyPos ||
                    _stateContext.InputMessage == MessageType.ReplyNeg)
                {
                    response = messageBuilder!.BuildErr(response);
                    _stateContext.CurrentState = StateType.End;
                    
                    return true;
                }
                
                break;
            
            case StateType.Join:
                
                if (_stateContext.InputMessage == MessageType.None && commandParser != null)
                {
                    response = messageBuilder!.BuildBye();
                    _stateContext.CurrentState = StateType.End;
                    
                    return true;
                }

                if (_stateContext.InputMessage == MessageType.Msg)
                {
                    
                    return true;
                }

                if (_stateContext.InputMessage == MessageType.ReplyPos ||
                    _stateContext.InputMessage == MessageType.ReplyNeg)
                {
                    _stateContext.CurrentState = StateType.Open;
                    
                    return true;
                }
                
                break;
            
            case StateType.End:
                
                break;
        }
        
        return false;
    }
    
    public void ProcessIncomingMessage(string message, MessageType type)
    {
        _stateContext.InputMessage = type;
        StateChanger(message, out _);
        _stateContext.InputMessage = MessageType.None;
    }
}